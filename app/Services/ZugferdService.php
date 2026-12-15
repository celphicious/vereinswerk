<?php

namespace App\Services;

use App\Bill;
use App\Member;
use App\Setting;
use Carbon\Carbon;
use horstoeko\zugferdlaravel\Facades\ZugferdLaravel;
use horstoeko\zugferd\ZugferdDocumentBuilder;
use horstoeko\zugferd\codelists\ZugferdPaymentMeans;

class ZugferdService
{
    /**
     * Erstellt ein ZUGFeRD-Dokument und bettet es in ein bestehendes PDF ein
     *
     * @param string $pdfPath Vollständiger Pfad zum PDF
     * @param Bill $bill Rechnungsobjekt
     * @param Member $member Mitgliedsobjekt
     * @param array $invoiceItems Array von InvoiceItem Objekten
     * @param float $taxRate Steuersatz
     * @return bool Erfolg
     */
    public static function embedZugferdInPdf($pdfPath, $bill, $member, $invoiceItems, $taxRate)
    {
        try {
            // ZUGFeRD-Dokument im EN16931-Profil erstellen
            $document = ZugferdLaravel::createDocumentInEN16931Profile();
            
            // Dokument-Informationen setzen
            $invoiceYear = $bill->beitragsjahr ?? ($bill->rechnungsdatum ? Carbon::parse($bill->rechnungsdatum)->format('Y') : Carbon::now()->format('Y'));
            $invoiceRun  = $bill->lfdNr ?? $bill->rechnungsnummer ?? '';
            $invoiceId   = $invoiceYear . '_MB_' . ($member->kurzname ?? '') . '_' . $invoiceRun;
            $docDateSource = $bill->rechnungsdatumintern ?? $bill->rechnungsdatum ?? null;
            $docDate = $docDateSource
                ? Carbon::createFromFormat('Y-m-d', Carbon::parse($docDateSource)->format('Y-m-d'))
                : Carbon::now();
            $document->setDocumentInformation($invoiceId, '380', $docDate, $bill->waehrung ?? 'EUR',$invoiceId,null,Carbon::createFromFormat('Y-m-d', Carbon::parse($bill->faelligdatum)->format('Y-m-d')));

            // Liefer- / Leistungsdatum auf Belegebene (BT-72) setzen
            // Für unsere Rechnungen nutzen wir als Leistungsdatum das interne Rechnungsdatum,
            // falls vorhanden, ansonsten das Rechnungsdatum.
            $serviceDateSource = $bill->rechnungsdatumintern ?? $bill->rechnungsdatum ?? null;
            if ($serviceDateSource) {
                $serviceDate = Carbon::createFromFormat('Y-m-d', Carbon::parse($serviceDateSource)->format('Y-m-d'));
                $document->setDocumentSupplyChainEvent($serviceDate);
            }

            // Seller (Verein) Informationen setzen
            self::setSellerInformation($document);

            // Buyer (Member) Informationen setzen
            self::setBuyerInformation($document, $member);

            // Rechnungsposten hinzufügen
            self::addLineItems($document, $invoiceItems, $taxRate);

            // Gesamtbeträge aus Zeilen (NETTO) ableiten
            $netAmount = round(array_reduce($invoiceItems, function ($carry, $i) {
                $qty = (float) ($i->quantity ?? 1);
                $ppu = (float) ($i->price_per_unit ?? 0);
                return $carry + round($qty * $ppu, 2);
            }, 0.0), 2);
            $taxAmount = round($netAmount * ($taxRate / 100), 2);
            $grossAmount = round($netAmount + $taxAmount, 2);

            // Steuerzusammenfassung (eine Rate)
            if ($taxAmount > 0) {
                $document->addDocumentTax(
                    'S',
                    'VAT',
                    $netAmount,
                    $taxAmount,
                    $taxRate
                );
            }

            // Summation gemäß Doku
            $document->setDocumentSummation(
                $grossAmount,   // Grand total amount
                $grossAmount,   // Due payable amount
                $netAmount,     // Line net total
                0.0,            // Charge total amount
                0.0,            // Allowance total amount
                $netAmount,     // Tax basis total amount
                $taxAmount,     // Tax total amount
                0.0,            // Rounding amount
                0.0             // Prepaid amount
            );

            // Zahlungsbedingungen setzen, falls vorhanden
            if ($bill->faelligdatum) {
                $document->addDocumentPaymentTerm(
                    'Zahlbar bis ' . Carbon::parse($bill->faelligdatum)->format('d.m.Y')
                );
            }

            // XML in PDF einbetten
            ZugferdLaravel::buildMergedPdfByDocumentBuilder($document, $pdfPath, $pdfPath);

            return true;
        } catch (\Exception $e) {
            \Log::error('ZUGFeRD Fehler: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Setzt die Seller-Informationen (Verein) aus Settings
     *
     * @param ZugferdDocumentBuilder $document
     */
    private static function setSellerInformation($document)
    {
        $name = Setting::where('attribut', 'club_name')->first()->wert ?? '';
        $address = Setting::where('attribut', 'club_address')->first()->wert ?? '';
        $code = Setting::where('attribut', 'club_code')->first()->wert ?? '';
        $court = Setting::where('attribut', 'club_gericht')->first()->wert ?? '';
        $taxNumber = Setting::where('attribut', 'club_steuernr')->first()->wert ?? '';
        $vatId = Setting::where('attribut', 'club_ustid')->first()->wert ?? '';
        $iban = Setting::where('attribut', 'club_iban')->first()->wert ?? '';
        $bic = Setting::where('attribut', 'club_bic')->first()->wert ?? '';

        // Adresse aufteilen (PLZ und Ort aus code extrahieren)
        $addressParts = explode(' ', $code, 2);
        $postalCode = $addressParts[0] ?? '';
        $city = $addressParts[1] ?? '';

        // Verkäufer (Name + optionale Referenz/ID)
        $document->setDocumentSeller($name, '');

        // Steuerkennungen (FC = Steuernummer, VA = USt-IdNr.)
        if (!empty($taxNumber)) {
            $document->addDocumentSellerTaxRegistration('FC', $taxNumber);
        }
        if (!empty($vatId)) {
            $document->addDocumentSellerTaxRegistration('VA', $vatId);
        }

        // Verkäuferadresse
        $document->setDocumentSellerAddress($address, '', '', $postalCode, $city, 'DE');

        // Rechtliche Angaben (REG) als strukturierte Notiz hinterlegen
        $regParts = [];
        if (!empty($court)) {
            $regParts[] = $court;
        }
        if (!empty($taxNumber)) {
            $regParts[] = 'Steuer-Nr. ' . $taxNumber;
        }
        if (!empty($vatId)) {
            $regParts[] = 'USt-IdNr. ' . $vatId;
        }
        if (!empty($regParts)) {
            // SubjectCode REG kennzeichnet register-/rechtsbezogene Angaben
            $document->addDocumentNote(implode(' | ', $regParts), null, 'REG');
        }

        // Bankverbindung setzen, falls vorhanden
        if ($iban && $bic) {
            $document->addDocumentPaymentMean(
                ZugferdPaymentMeans::UNTDID_4461_58,
                null,
                null,
                null,
                null,
                null,
                $iban,
                $name !== '' ? $name : \App\Support\Branding::clubName(),
                null,
                null
            );
        }
    }

    /**
     * Setzt die Buyer-Informationen (Member)
     *
     * @param ZugferdDocumentBuilder $document
     * @param Member $member
     */
    private static function setBuyerInformation($document, $member)
    {
        $name = $member->display_name ?? '';
        $address = $member->strasse ?? '';
        $postalCode = $member->plz ?? '';
        $city = $member->ort ?? '';
        $vatId = $member->ustidnr ?? '';
        $buyerRef = $member->mitgliedsnummer ?? '';

        // Käufer (Name + optionale Referenz)
        $document->setDocumentBuyer($name);

        // Käuferadresse
        $document->setDocumentBuyerAddress($address, '', '', $postalCode, $city, 'DE');

        // BT-10 Buyer reference
        if (!empty($buyerRef)) {
            $document->addDocumentBuyerId($buyerRef);
        }
    }

    /**
     * Fügt Rechnungsposten hinzu
     *
     * @param ZugferdDocumentBuilder $document
     * @param array $invoiceItems Array von InvoiceItem Objekten
     * @param float $taxRate Steuersatz
     */
    private static function addLineItems($document, $invoiceItems, $taxRate)
    {
        $positionIndex = 1;
        foreach ($invoiceItems as $item) {
            $description = $item->title ?? '';
            $quantity = (float) ($item->quantity ?? 1);
            $unitPrice = (float) ($item->price_per_unit ?? 0);
            $lineNet = round($quantity * $unitPrice, 2);

            $document
                ->addNewPosition((string) $positionIndex)
                ->setDocumentPositionProductDetails($description, '', null)
                ->setDocumentPositionGrossPrice($unitPrice)
                ->setDocumentPositionNetPrice($unitPrice)
                ->setDocumentPositionQuantity($quantity, 'C62') // Stück (C62 = piece)
                ->addDocumentPositionTax('S', 'VAT', $taxRate)
                ->setDocumentPositionLineSummation($lineNet);

            $positionIndex++;
        }
    }
}

