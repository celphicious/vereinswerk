 @php
	$vwColors = app(\App\Services\ThemeService::class)->mailColors();
	$vwInk = $vwColors['ink'];
	$vwDeep = $vwColors['deep'];
@endphp
<!DOCTYPE html>
<html>
<head>
<title>Stammdaten {{ $member->mitgliedsnummer }}</title>
<style type="text/css">

	.page-break {
	 page-break-after: always;
	}

	body {
	    font-family: helvetica;
		font-size:10pt;
	}
	div.rightside {
		text-align:right;
	}
	div.whole {
		margin-left:40px;
		width:640px;
	}
	table.rightside > tbody > tr > td {
		text-align:right;
		font-size:10px;
	}
	
	table.rightside {
		float:right;
	}
	
	/*table.bluetable {
		width:100%;
	}*/
	
	table.bluetable > thead > tr > th {
		color:white;
		background-color:{{ $vwInk }};
		
	}
	
	table.bluetable > tbody > tr > td {
		color:white;
		background-color:{{ $vwDeep }};
		text-align:center;
		padding:10px;
	}
	
	caption {
	    text-align:left;
	}
	
	div.sectionBill1 {
		position:absolute;
		top:450px;
	}
	
	div.sectionBill2 {
		position:absolute;
		top:540px;
	}
	div.billnote {
		position:absolute;
		bottom:10px;
		color: {{ $vwDeep }};
	}
	
	table.billtable {
		border-spacing: 20px;
  	  	border-collapse: collapse;
  		width:100%;
		border-collapse: collapse;
	}
	table.billtable > thead > tr > th {
		color:white;
		font-size:13px;
		padding: 15px;
		background-color:{{ $vwInk }};
		
	}
	table.billtable > tbody > tr > td {
		color:black;
		padding: 5px;
		font-size:11px;
		/*background-color:	rgb(135, 193, 230);*/
		text-align:center;
	}

	
</style>
</head>

<body>
<div>
	<img height="80px" src="{{ \App\Support\Branding::logoPath() }}">&nbsp;&nbsp;&nbsp;
	<span style="font-size:18pt;font-weight:bold;vertical-align:middle;">{{ \App\Support\Branding::clubName() }}</span>
</div>
<h1>Stammdatenblatt für Mitglied {{ $member->mitgliedsnummer}}</h1>
<h5>aktualisiert am {{ now()->format("d.m.Y, H:m") }}</h5>

	<h4>Mitgliedsinformationen</h4>

@if($member->isPerson())

<h3>Mitgliedsart: {{ $member->type_name }} (natürliche Person)</h3>

		@foreach($member->persons as $person)
		<table class="bluetable">
			<thead>
				<tr>
				<th>Datenbezeichner</th>
				<th>Datensatz</th>
			</tr>
			</thead>
			<tbody >
				<tr>
					<td>Status</td>
					<td>@switch($member->status)
										@case('a')
											gekündigt
											@break
										@case('b')
											ausgeschieden
											@break
										@case('c')
											insolvent
											@break
										@case('d')
											aktiv
											@break
										@case('e')
											passiv
											@break
										@case('f')
											unbestätigt
											@break
									@endswitch</td>
				</tr>
				<tr>
					<td>Anrede</td>
					<td>{{ $person->anrede }}</td>
				</tr>
				<tr>
					<td>Titel</td>
					<td>{{ $person->titel }}</td>
				</tr>
				<tr>	
					<td>Vorname</td>
					<td>{{ $person->vorname }}</td>
				</tr>
				<tr>	
					<td>Nachname</td>
					<td>{{ $person->nachname }}</td>
				</tr>
				<tr>	
					<td>Funktion</td>
					<td>{{ $person->funktion }}</td>
				</tr>
				<tr>	
					<td>Strasse</td>
					<td>{{ $member->strasse }}</td>
				</tr>
				<tr>	
					<td>PLZ</td>
					<td>{{ $member->plz }}</td>
				</tr>
				<tr>	
					<td>Ort</td>
					<td>{{ $member->ort }}</td>
				</tr>
				<tr>	
					<td>Telefon</td>
					<td>{{ $person->tel }}</td>
				</tr>
				<tr>	
					<td>Mobil</td>	
					<td>{{ $person->mobil }}</td>
				</tr>
				<tr>			
					<td>Email</td>
					<td>{{ $person->email }}</td>	
				</tr>
				<tr>			
					<td>Bank</td>
					<td>{{ $member->bank }}</td>
				</tr>
				<tr>			
					<td>IBAN</td>
					<td>{{ $member->iban }}</td>
				</tr>
				<tr>			
					<td>BIC</td>
					<td>{{ $member->bic }}</td>
				</tr>
				<tr>			
					<td>Eintrittsdatum</td>
					<td>{{ $member->eintritt }}</td>
				</tr>
				<tr>			
					<td>Kündigungsdatum</td>
					<td>{{ $member->kuendigung }}</td>					
				</tr>
		
			</tbody>
		</table>
		@endforeach
@else

<table class="bluetable">
	<thead>
		<tr>
			<th scope="col">Datenbezeichner</th>
			<th scope="col">Datensatz</th>
			<!--<th scope="col">Firmenname</th>
			<th scope="col">Status</th>
			<th scope="col">Mitgliedsstatus</th>
			<th scope="col">Strasse</th>
			<th scope="col">PLZ</th>
			<th scope="col">Ort</th>
			<th scope="col">Webseite</th>
			<th scope="col">Handelsregister-Nr</th>
			<th scope="col">UstId Nummer</th>
			<th scope="col">Bank</th>			
			<th scope="col">IBAN</th>
			<th scope="col">BIC</th>
			<th scope="col">Eintritt</th>
			<th scope="col">Kündigung</th>-->
		</tr>
	</thead>
	<tbody >
		<tr>
			<td>{{ $member->isPerson() ? 'Name' : 'Name der Organisation' }}</td>
			<td>{{ $member->display_name }}</td>
		</tr>
		<tr>
			<td>Status</td>
			<td>@switch($member->status)
								@case('a')
									gekündigt
									@break
								@case('b')
									ausgeschieden
									@break
								@case('c')
									insolvent
									@break
								@case('d')
									aktiv
									@break
								@case('e')
									passiv
									@break
							@endswitch</td>
		</tr>
		<tr>
			<td>Mitgliedsart</td>
			<td>{{ $member->type_name }}</td>
		</tr>
		<tr>
			<td>Strasse</td>			
			<td>{{ $member->strasse }}</td>
		</tr>
		<tr>			
			<td>PLZ</td>
			<td>{{ $member->plz }}</td>
		</tr>
		<tr>			
			<td>Ort</td>
			<td>{{ $member->ort }}</td>
		</tr>
		<tr>			
			<td>Webseite</td>
			<td>{{ $member->webseite }}</td>
		</tr>
		<tr>			
			<td>Handelsregister Nummer</td>
			<td>{{ $member->hrnummer }}</td>
		</tr>
		<tr>			
			<td>UStID Nummer</td>
			<td>{{ $member->ustidnr }}</td>
		</tr>
		<tr>			
			<td>Bank</td>
			<td>{{ $member->bank }}</td>
		</tr>
		<tr>			
			<td>IBAN</td>
			<td>{{ $member->iban }}</td>
		</tr>
		<tr>			
			<td>BIC</td>
			<td>{{ $member->bic }}</td>
		</tr>
		<tr>			
			<td>Eintrittsdatum</td>
			<td>{{ $member->eintritt }}</td>
		</tr>
		<tr>			
			<td>Kündigungsdatum</td>
			<td>{{ $member->kuendigung }}</td>					
		</tr>
	</tbody>
</table>


<br>
<h3>Dieses Mitglied verfügt über {{ count($member->persons) }} Kontakte</h3>

<div class="page-break"></div>
		<h4>Hauptkontakt des Mitglieds:</h4>

		@foreach($member->persons as $person)
		@if($person->type=='f')
<table class="bluetable">
	<thead>
		<tr>
			<th scope="col">Datenbezeichner</th>
			<th scope="col">Datensatz</th>
			
		</tr>
	</thead>
	<tbody >
		<tr>
			<td>Anrede</td>
			<td>{{ $person->anrede }}</td>
		</tr>
		<tr>	
			<td>Titel</td>			
			<td>{{ $person->titel }}</td>
		</tr>
		<tr>	
			<td>Vorname</td>
			<td>{{ $person->vorname }}</td>
		</tr>
		<tr>	
			<td>Nachname</td>
			<td>{{ $person->nachname }}</td>
		</tr>
		<tr>	
			<td>Funktion</td>
			<td>{{ $person->funktion }}</td>
		</tr>
		<tr>	
			<td>Strasse</td>
			<td>{{ $person->strasse }}</td>
		</tr>
		<tr>	
			<td>PLZ</td>
			<td>{{ $person->plz }}</td>
		</tr>
		<tr>	
			<td>Ort</td>
			<td>{{ $person->ort }}</td>
		</tr>
		<tr>	
			<td>Telefon</td>
			<td>{{ $person->tel }}</td>
		</tr>
		<tr>	
			<td>Mobil</td>			
			<td>{{ $person->mobil }}</td>
		</tr>
		<tr>	
			<td>Email</td>
			<td>{{ $person->email }}</td>
			<!-- 
            $table->string('extFirma')->nullable();
            $table->string('kostenstelle')->nullable();
            $table->string('rechnungskennung')->nullable();
            $table->string('kennungstyp')->nullable();
			-->
		</tr>

		
	</tbody>
</table>
		@endif
		@endforeach

@if($mailcount!=0)

<div class="page-break"></div>

				
		<h4>Mailempfänger des Mitglieds:</h4>
		<table>
		@foreach($member->persons->where('type','a') as $person)
			@if($loop->iteration % 2 == 1)
			<tr>
			@endif	
		<td>
		<table class="bluetable" style="margin: 20px; font-size:80%;">
			<thead>
				<tr>
					<th scope="col">Datenbezeichner</th>
					<th scope="col">Datensatz</th>
				</tr>
			</thead>
			<tbody >
				
				<tr>
					<td>Anrede</td>
					<td>{{ $person->anrede }}</td>			
				</tr>	
				<tr>		
					<td>Titel</td>
					<td>{{ $person->titel }}</td>
				</tr>
				<tr>	
					<td>Vorname</td>
					<td>{{ $person->vorname }}</td>
				</tr>
				<tr>	
					<td>Nachname</td>
					<td>{{ $person->nachname }}</td>
				</tr>
				<tr>	
					<td>Funktion</td>
					<td>{{ $person->funktion }}</td>
				</tr>
				<tr>	
					<td>Strasse</td>
					<td>{{ $person->strasse }}</td>
				</tr>
				<tr>	
					<td>PLZ</td>
					<td>{{ $person->plz }}</td>
				</tr>
				<tr>	
					<td>Ort</td>
					<td>{{ $person->ort }}</td>
				</tr>
				<tr>	
					<td>Telefon</td>
					<td>{{ $person->tel }}</td>
				</tr>
				<tr>	
					<td>Mobil</td>		
					<td>{{ $person->mobil }}</td>
				</tr>
				<tr>	
					<td>Email</td>
					<td>{{ $person->email }}</td>
				</tr>
				
		
			</tbody>
		</table>
		</td>
			@if($loop->iteration % 2 == 0)
			</tr>
			@endif
			@if($loop->iteration % 4 == 0)
			<div class="page-break"></div>
			@endif
		@endforeach
		</table>
@endif

		@foreach($member->persons as $person)
		@if($person->type=='b')
		<div class="page-break"></div>
		
		<h4>gesonderter Rechnungsempfänger des Mitglieds:</h4>
		
<table class="bluetable">
	<thead>
		<tr>
			<th scope="col">Datenbezeichner</th>
			<th scope="col">Datensatz</th>
		</tr>
	</thead>
	<tbody >
		<tr>
			<td>Anrede</td>
			<td>{{ $person->anrede }}</td>			
		</tr>		
		<tr>	
			<td>Titel</td>
			<td>{{ $person->titel }}</td>
		</tr>
		<tr>	
			<td>Vorname</td>
			<td>{{ $person->vorname }}</td>
		</tr>
		<tr>	
			<td>Nachname</td>
			<td>{{ $person->nachname }}</td>
		</tr>
		<tr>	
			<td>Funktion</td>
			<td>{{ $person->funktion }}</td>
		</tr>
		<tr>	
			<td>Strasse</td>
			<td>{{ $person->strasse }}</td>
		</tr>
		<tr>	
			<td>PLZ</td>
			<td>{{ $person->plz }}</td>
		</tr>
		<tr>	
			<td>Ort</td>
			<td>{{ $person->ort }}</td>
		</tr>
		<tr>	
			<td>Telefon</td>
			<td>{{ $person->tel }}</td>
		</tr>
		<tr>	
			<td>Mobil</td>		
			<td>{{ $person->mobil }}</td>
		</tr>
		<tr>	
			<td>Email</td>
			<td>{{ $person->email }}</td>
		</tr>
		<tr>	
			<td>externe Firma</td>
			<td>{{ $person->extFirma }}</td>
		</tr>
		<tr>	
			<td>gesondere Kostenstelle/Rechnungsstelle</td>
			<td>{{ $person->kostenstelle }}</td>
		</tr>
		<tr>	
			<td>Rechnungskennung</td>		
			<td>{{ $person->rechnungskennung }}</td>
		</tr>
		<tr>	
			<td>Kennungstyp</td>
			<td>{{ $person->kennungstyp }}</td>			
		</tr>

		
	</tbody>
</table>
		@endif
		@endforeach


		

		@foreach($member->persons as $person)
		@if($person->type=='c')
		<div class="page-break"></div>
		
		<h4>gesonderter Regulierer des Mitglieds:</h4>
		
<table class="bluetable">
	<thead>
		<tr>
			<th scope="col">Datenbezeichner</th>
			<th scope="col">Datensatz</th>
		</tr>
	</thead>
	<tbody >
		<tr>
			<td>Anrede</td>
			<td>{{ $person->anrede }}</td>			
		</tr>	
		<tr>		
			<td>Titel</td>
			<td>{{ $person->titel }}</td>
		</tr>
		<tr>	
			<td>Vorname</td>
			<td>{{ $person->vorname }}</td>
		</tr>
		<tr>	
			<td>Nachname</td>
			<td>{{ $person->nachname }}</td>
		</tr>
		<tr>	
			<td>Funktion</td>
			<td>{{ $person->funktion }}</td>
		</tr>
		<tr>	
			<td>Strasse</td>
			<td>{{ $person->strasse }}</td>
		</tr>
		<tr>	
			<td>PLZ</td>
			<td>{{ $person->plz }}</td>
		</tr>
		<tr>	
			<td>Ort</td>
			<td>{{ $person->ort }}</td>
		</tr>
		<tr>	
			<td>Telefon</td>
			<td>{{ $person->tel }}</td>
		</tr>
		<tr>	
			<td>Mobil</td>		
			<td>{{ $person->mobil }}</td>
		</tr>
		<tr>	
			<td>Email</td>
			<td>{{ $person->email }}</td>
		</tr>
		<tr>	
			<td>externe Reguliererfirma</td>
			<td>{{ $person->extFirma }}</td>
		</tr>
		<tr>	
			<td>gesondere Kostenstelle/Rechnungsstelle</td>
			<td>{{ $person->kostenstelle }}</td>
		</tr>
		<tr>	
			<td>Rechnungskennung</td>		
			<td>{{ $person->rechnungskennung }}</td>
		</tr>
		<tr>	
			<td>Kennungstyp</td>
			<td>{{ $person->kennungstyp }}</td>			
		</tr>

		
	</tbody>
</table>
		@endif
		@endforeach
		
		
		
		@endif		


</body>

</html> 

