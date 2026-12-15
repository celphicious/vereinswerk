<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Person;
use App\Member;
use Illuminate\Support\Facades\Redirect;

class PersonController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
	
	public function show($id){
		$person = Person::find($id);
		return view('pages.personshow',['data' => $person]);
	}

	public function create($id){
		return view('pages.personcreate',['memberID'=>$id]);
	}

    public function doCreate(Request $request){
        $person = new Person;

        $person->anrede = $request->get('anrede');
        $person->titel = $request->get('titel');
        $person->vorname = $request->get('vorname');
        $person->funktion = $request->get('funktion');
        $person->nachname = $request->get('nachname');
        $person->strasse = $request->get('strasse');
        $person->ort = $request->get('ort');
        $person->plz = $request->get('plz');
        if(!empty($request->tel)) {
            $person->tel = $request->get('tel');
        }
        if(!empty($request->mobil)) {
            $person->mobil = $request->get('mobil');
        }
        $person->email = $request->get('email');

        $person->memberID = $request->get('member_id');

        $person->type = $request->get('type');
		
        if(!empty($request->extFirma)){
            $person->extFirma = $request->get('extFirma');
        }
		
        if(!empty($request->kostenstelle)){
            $person->kostenstelle = $request->get('kostenstelle');
        }

		if(!empty($request->kennungstyp)){
            $person->kennungstyp = $request->get('kennungstyp');
		}

        if(!empty($request->rechnungskennung)){
            $person->rechnungskennung = $request->get('rechnungskennung');
        }

        if(!empty($request->ustidnr)){
            $person->ustidnr = $request->get('ustidnr');
        }

        if(!empty($request->bank)){
            $person->bank = $request->get('bank');
        }

        if(!empty($request->iban)){
            $person->iban = $request->get('iban');
        }

        if(!empty($request->bic)){
            $person->bic = $request->get('bic');
        }

        $person->save();

        return redirect('members')->with('success', "Neue Person erfolgreich angelegt!");
    }

	public function edit($id){
        $person = Person::find($id);

        return view('pages.personedit',['person' => $person]);
    }

    public function doEdit(Request $request){
        $person = Person::find($request->get('user_id'));
        $person->anrede = $request->get('anrede');
        $person->titel = $request->get('titel');
        $person->vorname = $request->get('vorname');
        $person->nachname = $request->get('nachname');
        $person->strasse = $request->get('strasse');
		$person->ort = $request->get('ort');
        $person->plz = $request->get('plz');
        $person->tel = $request->get('tel');
        $person->mobil= $request->get('mobil');
        $person->email = $request->get('email');
        $person->funktion = $request->get('funktion');

		$member_id = $person->memberID;
		if($request->get('type')=='b' or $request->get('type')=='c' or $request->get('type')=='f'){
			$persons = Member::find($member_id)->persons()->get();
			$alreadyOwned = false;
			foreach($persons as $checkperson){
				if($checkperson->id != $person->id){
					if($checkperson->type == $request->get('type')){
						$alreadyOwned = true;
					}
				}
			}
			if($alreadyOwned == false){
					$person->type = $request->get('type');
			}else{
				return Redirect::back()->with('error', 'Nur ein Rechnungsempfänger/Regulierer/Hauptkontakt pro Unternehmen möglich!');
			}
		}else{
            $person->type = $request->get('type');
        }
		
		if($request->get('einvoice_set') == "1"){
            $person->einvoice_set = 1;
		}else{
            $person->einvoice_set = 0;
		}
		
		if(!empty($request->einvoice1)){
            $person->einvoice1 = $request->get('einvoice1');
		}
		if(!empty($request->einvoice2)){
            $person->einvoice2 = $request->get('einvoice2');
		}
		if(!empty($request->einvoice3)){
            $person->einvoice3 = $request->get('einvoice3');
		}
		if(!empty($request->einvoice4)){
            $person->einvoice4 = $request->get('einvoice4');
		}
		if(!empty($request->einvoice5)){
            $person->einvoice5 = $request->get('einvoice5');
		}
		if(!empty($request->einvoice6)){
            $person->einvoice6 = $request->get('einvoice6');
		}

		if($request->kennzeichen == "0"){
			$person->rechnungskennung = NULL;
			$person->kennungstyp = NULL;
		}else{
			if(!empty($request->kennungstyp)){
	            $person->kennungstyp = $request->get('kennungstyp');
			}
	        if(!empty($request->rechnungskennung)){
	            $person->rechnungskennung = $request->get('rechnungskennung');
	        }else{
	        	$person->rechnungskennung = "";
	        }
		}
       

        if(!empty($request->ustidnr)){
            $person->ustidnr = $request->get('ustidnr');
        }
		
        if(!empty($request->extFirma)){
            $person->extFirma = $request->get('extFirma');
        }else{
        	$person->extFirma = "";
        }
		
        if(!empty($request->kostenstelle)){
            $person->kostenstelle = $request->get('kostenstelle');
        }else{
        	$person->kostenstelle = "";
        }

        if(!empty($request->bank)){
            $person->bank = $request->get('bank');
        }

        if(!empty($request->iban)){
            $person->iban = $request->get('iban');
        }

        if(!empty($request->bic)){
            $person->bic = $request->get('bic');
        }

        $person->save();
        return redirect('members')->with('success', 'Person erfolgreich aktualisiert');
    }

    public function delete($id){
        Person::find($id)->delete();
        return redirect('members')->with('success', "Person erfolgreich gelöscht!");
    }
}
