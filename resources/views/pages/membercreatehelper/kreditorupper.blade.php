  @push('headscript')
  <!-- Scripts -->
  <script>		
		function kreditorToggle(){
		    if($('#kreditortoggle').prop('checked') == true){
		        $('#kredtype').val("person");
				$("#firmaGroup").hide();
				$('#personGroup').show();
		    }else{
		        $('#kredtype').val("firma");
				$("#firmaGroup").show();
				$('#personGroup').hide();
		    }
		}
		
		$(document).ready(function() {
			$("#firmaGroup").show();
			$('#personGroup').hide();
		});
  </script>
  <script src="{{ asset('js/updateForm.js')}}"></script>

  @endpush
                        
					  <div id="kreditorUpperBlock">
						  
						  
					        <!-- Text input-->
                            <div class="form-group">
                                <label class="col-md-4 control-label" for="kreditornummer">Kreditornummer</label>
                                <div class="col-md-5">
                                    <input id="kreditornummer" name="kreditornummer" type="text" placeholder="" class="form-control input-md"  value="{{ old('nmitgliedsnummer') }}">

                                </div>
                            </div>
							
							<input type="hidden" name="kredtype" id="kredtype" value="firma">
                            <p class="col-md-4"><span>vom Typ:</span>
							<input type="checkbox" class="kennungsToggle" onchange="kreditorToggle()" data-toggle="toggle" name="kreditortoggle" id="kreditortoggle" data-width="100px" data-on="Person" data-off="Firma"></p>
						  
						  
					        <!-- Text input-->
                            <div id="firmaGroup" class="form-group">
								<div class="form-group">
                                <label class="col-md-4 control-label" for="kredfirma">Firma</label>
                                <div class="col-md-5">
                                    <input id="kredfirma" name="kredfirma" type="text" placeholder="" class="form-control input-md"  value="{{ old('kredfirma') }}">

                                </div>
								</div>
								<div class="form-group">
                          
                                <label class="col-md-4 control-label" for="kredkurzname">Kurzname</label>
                                <div class="col-md-4">
                                    <input id="kredkurzname" name="kredkurzname" type="text" placeholder="optional" class="form-control input-md" value="{{ old('kredkurzname') }}">

                                </div>
								</div>
                            </div>
							
				        <div id="personGroup" class="form-group">
							<div class="form-group">
		                        <label class="col-sm-3 control-label" for="kredanrede">Anrede</label>
		                        <div class="col-sm-3">
		                            <select id="kredanrede" name="kredanrede" class="form-control" >
		                                <option value="Herr">Herr</option>
		                                <option value="Frau">Frau</option>
		                            </select>
		                        </div>
							</div>

							<div class="form-group">
	                           <label class="col-md-4 control-label" for="kredtitel">Titel</label>
	                           <div class="col-md-5">
	                               <input id="kredtitel" name="kredtitel" type="text" placeholder="optional" class="form-control input-md" value="{{ old('kredtitel') }}">

	                           </div>
							</div>

							<div class="form-group">
	                           <label class="col-md-4 control-label" for="kredvorname">Vorname</label>
	                           <div class="col-md-5">
	                               <input id="kredvorname" name="kredvorname" type="text" placeholder="" class="form-control input-md"  value="{{ old('kredvorname') }}">

	                           </div>
							 </div>
							 
							<div class="form-group"> 
	                           <label class="col-md-4 control-label" for="krednachname">Nachname</label>
	                           <div class="col-md-5">
	                               <input id="krednachname" name="krednachname" type="text" placeholder="" class="form-control input-md"  value="{{ old('krednachname') }}">

	                           </div>
							</div>

							<div class="form-group">
	                           <label class="col-md-4 control-label" for="kredfunktion">Beruf</label>
	                           <div class="col-md-5">
	                               <input id="kredfunktion" name="kredfunktion" type="text" placeholder="" class="form-control input-md"  value="{{ old('kredfunktion') }}">

	                           </div>
							</div>
                       </div>

                           

                            <!-- Text input-->
                            <div class="form-group">
                                <label class="col-md-4 control-label" for="kredstrasse">Strasse/Hausnr</label>
                                <div class="col-md-5">
                                    <input id="kredstrasse" name="kredstrasse" type="text" placeholder="" class="form-control input-md"  value="{{ old('kredstrasse') }}">

                                </div>
                            </div>

                            <!-- Text input-->
                            <div class="form-group">
                                <label class="col-md-4 control-label" for="kredplz">Postleitzahl</label>
                                <div class="col-md-2">
                                    <input id="kredplz" name="kredplz" type="text" placeholder="" class="form-control input-md"  value="{{ old('kredplz') }}">

                                </div>
                            </div>

                            <!-- Text input-->
                            <div class="form-group">
                                <label class="col-md-4 control-label" for="kredort">Ort</label>
                                <div class="col-md-4">
                                    <input id="kredort" name="kredort" type="text" placeholder="" class="form-control input-md"  value="{{ old('kredort') }}">

                                </div>
                            </div>
							

                            <!-- Text input-->
                            <div class="form-group">
                                <label class="col-md-4 control-label" for="kredhrnummer">Handelsregister Nummer</label>
                                <div class="col-md-4">
                                    <input id="kredhrnummer" name="kredhrnummer" type="text" placeholder="optional" class="form-control input-md" value="{{ old('kredhrnummer') }}">

                                </div>
                            </div>

                            <!-- Text input-->
                            <div class="form-group">
                                <label class="col-md-4 control-label" for="kredustidnr">UstIDNr</label>
                                <div class="col-md-4">
                                    <input id="kredustidnr" name="kredustidnr" type="text" placeholder="optional" class="form-control input-md"  value="{{ old('kredustidnr') }}">

                                </div>
                            </div>
							
		                    <!-- Text input-->
		                    <div class="form-group">
		                        <label class="col-md-4 control-label" for="kredbank">Bank</label>
		                        <div class="col-md-4">
		                            <input id="kredbank" name="kredbank" type="text" placeholder="" class="form-control input-md"  value="{{ old('kredbank') }}">

		                        </div>
		                    </div>

		                    <!-- Text input-->
		                    <div class="form-group">
		                        <label class="col-md-4 control-label" for="krediban">IBAN</label>
		                        <div class="col-md-4">
		                            <input id="krediban" name="krediban" type="text" placeholder="" class="form-control input-md"   value="{{ old('krediban') }}">

		                        </div>
		                    </div>

		                    <!-- Text input-->
		                    <div class="form-group">
		                        <label class="col-md-4 control-label" for="kredbic">BIC</label>
		                        <div class="col-md-4">
		                            <input id="kredbic" name="kredbic" type="text" placeholder="" class="form-control input-md"  value="{{ old('kredbic') }}">

		                        </div>
		                    </div>
							
                           </div>
							
							
							
							
							

                       