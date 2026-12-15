 <!DOCTYPE html>
<html>
<head>
<title>Adressaufkleber</title>
<style type="text/css">

	.page-break {
	 page-break-after: always;
	}

	body {
	    font-family: helvetica;
		font-size:9pt;
		margin-top:15.9mm;
		margin-left:4.7mm;
	}
	
	table {
      width: 20.07cm;
	  height:266.7mm;
	  table-layout: auto; 
	  spacing:0;
	  border-collapse:collapse;
	}
	
	td.sticker {
	vertical-align:middle;
	  width: 89.1mm;
      height: 37.8mm;
	  padding: 0 5mm 0 5mm ;
	  border: none;
	  word-wrap:normal;
	  @if($logo_only == true)
	  text-align:center;
	  @endif
	}
	
	td.spacer {
		min-width: 2.54mm;
		max-width: 2.54mm;
  	  width: 2.54mm;
      height: 37.8mm;
	  padding-left:2.50mm;
	  spacing:0;
  	  border: none;
	}
	
	.logos {
		width:130px;
		border:none;
	}
	
    /* Three image containers (use 25% for four, and 50% for two, etc) */
   .column {
     float: left;
     width: 50%;
   }

   /* Clear floats after image containers */
   .row::after {
     content: "";
     clear: both;
     display: table;
   } 
	
	hr {
	    border: none;
	    height: 1px;
	    /* Set the hr color */
	    color: #9e9e9e; /* old IE */
	    background-color: #9e9e9e; /* Modern Browsers */
	}
	
	@page { 
	    size: 210mm 297mm;
		margin: 0;
	}

	
</style>
</head>
<body>
	
		
@foreach($members as $member)
	@if(($loop->index) % 14 == 0)
	<table>
		<tbody>
	@endif
	@if(($loop->index) % 2 == 0)
		<!-- open it up -->
		<tr>
			<td class="sticker">
					
					@if($logo_only == true)
					 <div class="row">
					  <div class="column">
					  <img class="logos" src="{{ \App\Support\Branding::logoPath() }}">
					  </div>
					  <div class="column">
					  <img class="logos" src="{{ \App\Support\Branding::logoPath() }}">
					  </div>
					</div>
					@else
					<div>
					  <img width="18px" style="vertical-align:bottom;" src="{{ \App\Support\Branding::logoPath() }}">
					<span style="font-size:5pt;line-height:0.4cm;"> {{ $club_name }}, {{ $club_address }}, {{ $club_code }}</span>					
				    </div>

					<hr>
					@if($member->isPerson())
						<strong>@if($member->persons()->first()->anrede == "Herr") Herrn @else Frau @endif {{ $member->persons()->first()->titel  }} 
						{{ $member->persons()->first()->vorname  }} {{ $member->persons()->first()->nachname  }}</strong><br>
						{{ $member->persons()->first()->strasse }}<br>
						{{ $member->persons()->first()->plz  }} {{ $member->persons()->first()->ort  }}
					@else
						@if(!empty($member->persons()->where('type',$rtype)->first()))
						
							@if(!empty($member->persons()->where('type',$rtype)->first()->extFirma))
								<strong>{{ $member->persons()->where('type',$rtype)->first()->extFirma }}</strong> <br>
							@else
								<strong>{{ $member->display_name }}</strong><br>
							@endif
							@if(!empty($member->persons()->where('type',$rtype)->first()->kostenstelle))
								{{ $member->persons()->where('type',$rtype)->first()->kostenstelle }} <br>
							@endif
							
							@if($member->persons()->where('type',$rtype)->first()->anrede == "Herr") Herrn @else Frau @endif									
							{{ $member->persons()->where('type',$rtype)->first()->titel }} 
							{{ $member->persons()->where('type',$rtype)->first()->vorname }} 
							{{ $member->persons()->where('type',$rtype)->first()->nachname }}<br>
							{{ $member->persons()->where('type',$rtype)->first()->strasse }}<br>
							{{ $member->persons()->where('type',$rtype)->first()->plz }} 						
							{{ $member->persons()->where('type',$rtype)->first()->ort }}
						@else
							<strong>{{ $member->display_name }}</strong><br>
							@if($member->persons()->where('type','f')->first()->anrede == "Herr") Herrn @else Frau @endif									
							{{ $member->persons()->where('type','f')->first()->titel }} 
							{{ $member->persons()->where('type','f')->first()->vorname }} 
							{{ $member->persons()->where('type','f')->first()->nachname }}<br>
							{{ $member->persons()->where('type','f')->first()->strasse }}<br>
							{{ $member->persons()->where('type','f')->first()->plz }} 						
							{{ $member->persons()->where('type','f')->first()->ort }}
						@endif
						
					@endif
					@endif
			</td>
			
	@else
			<td class="spacer"></td>
			<td class="sticker">
				
					@if($logo_only == true)
					 <div class="row">
					  <div class="column">
					  <img class="logos" src="{{ \App\Support\Branding::logoPath() }}">
					  </div>
					  <div class="column">
					  <img class="logos" src="{{ \App\Support\Branding::logoPath() }}">
					  </div>
					</div>
					@else
					<div>
					  <img width="18px" style="vertical-align:bottom;" src="{{ \App\Support\Branding::logoPath() }}">
					<span style="font-size:5pt;line-height:0.4cm;"> {{ $club_name }}, {{ $club_address }}, {{ $club_code }}</span>					
				    </div>
					<hr>
					@if($member->isPerson())
						<strong>@if($member->persons()->first()->anrede == "Herr") Herrn @else Frau @endif {{ $member->persons()->first()->titel  }} 
						{{ $member->persons()->first()->vorname  }}	{{ $member->persons()->first()->nachname }}</strong><br>
						{{ $member->strasse }}<br>
						{{ $member->plz }} {{ $member->ort }}
					@else
						@if(!empty($member->persons()->where('type',$rtype)->first()))
						
							@if(!empty($member->persons()->where('type',$rtype)->first()->extFirma))
								<strong>{{ $member->persons()->where('type',$rtype)->first()->extFirma }}</strong> <br>
							@else
								<strong>{{ $member->display_name }}</strong><br>
							@endif
							@if(!empty($member->persons()->where('type',$rtype)->first()->kostenstelle))
								{{ $member->persons()->where('type',$rtype)->first()->kostenstelle }} <br>
							@endif
							
							@if($member->persons()->where('type',$rtype)->first()->anrede == "Herr") Herrn @else Frau @endif									
							{{ $member->persons()->where('type',$rtype)->first()->titel }} 
							{{ $member->persons()->where('type',$rtype)->first()->vorname }} 
							{{ $member->persons()->where('type',$rtype)->first()->nachname }}<br>
							{{ $member->persons()->where('type',$rtype)->first()->strasse }}<br>
							{{ $member->persons()->where('type',$rtype)->first()->plz }} 						
							{{ $member->persons()->where('type',$rtype)->first()->ort }}
						@else
							<strong>{{ $member->display_name }}</strong><br>
							@if($member->persons()->where('type','f')->first()->anrede == "Herr") Herrn @else Frau @endif									
							{{ $member->persons()->where('type','f')->first()->titel }} 
							{{ $member->persons()->where('type','f')->first()->vorname }} 
							{{ $member->persons()->where('type','f')->first()->nachname }}<br>
							{{ $member->persons()->where('type','f')->first()->strasse }}<br>
							{{ $member->persons()->where('type','f')->first()->plz }} 						
							{{ $member->persons()->where('type','f')->first()->ort }}
						@endif
						
					@endif
					@endif
			</td>
		</tr>	
	@endif
	@if(($loop->index+1) % 14 == 0)
	<!-- close it down -->
		</tbody>
	</table>
	<div class="page-break"></div>
	@endif
@endforeach

@if((count($members) % 14) != 0)
<!-- complete fill if not full page of labels -->
	@if(count($members) % 2 == 1)
		<td class="spacer"></td>
		<td class="sticker">&nbsp;&nbsp;</td>
		</tr>	
		@for ($i = 0; $i < (7 - ((count($members)+1)/2) % 7); $i++)
			<tr>
			<td class="sticker"></td>
			<td class="spacer"></td>
			<td class="sticker"></td>
			</tr>
		@endfor
	@else
		@for ($i = 0; $i < (7 - (count($members)/2) % 7); $i++)
			<tr>
			<td class="sticker"></td>
			<td class="spacer"></td>
			<td class="sticker"></td>
			</tr>
		@endfor
	@endif
	
	</tbody>
	</table>
@endif

	
</body>

</html> 

