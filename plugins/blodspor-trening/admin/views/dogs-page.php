<div class="wrap blodspor-wrap">
    <h1>Mine Hunder</h1>
    
    <button id="add-dog-btn" class="button button-primary">
        <span class="dashicons dashicons-plus"></span> Registrer ny hund
    </button>
    
    <div id="dogs-list" class="blodspor-list">
        <p>Laster...</p>
    </div>
    
    <!-- Modal for å legge til/redigere hund -->
    <div id="dog-modal" class="blodspor-modal" style="display:none;">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 id="dog-modal-title">Registrer hund</h2>
            
            <form id="dog-form">
                <table class="form-table">
                    <tr>
                        <th><label for="dog-name">Hundens navn *</label></th>
                        <td><input type="text" id="dog-name" name="name" required class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="dog-breed">Rase</label></th>
                        <td><input type="text" id="dog-breed" name="breed" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="dog-birth-date">Fødselsdato</label></th>
                        <td><input type="date" id="dog-birth-date" name="birth_date"></td>
                    </tr>
                    <tr>
                        <th><label for="dog-level">Treningsnivå</label></th>
                        <td>
                            <select id="dog-level" name="training_level">
                                <option value="beginner">Nybegynner</option>
                                <option value="intermediate">Viderekommen</option>
                                <option value="advanced">Avansert</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="dog-notes">Notater</label></th>
                        <td><textarea id="dog-notes" name="notes" rows="4" class="large-text"></textarea></td>
                    </tr>
                    <tr>
                        <th><label for="dog-gps-source">GPS-kilde</label></th>
                        <td>
                            <select id="dog-gps-source" name="gps_source">
                                <option value="phone">📱 Telefon GPS</option>
                                <option value="xexun">🐕 Xexun GPS Halsbånd</option>
                            </select>
                            <p class="description">Velg om du vil bruke telefon GPS eller Xexun GPS-halsbånd for tracking</p>
                        </td>
                    </tr>
                    <tr id="xexun-imei-row" style="display:none;">
                        <th><label for="dog-xexun-imei">Xexun IMEI *</label></th>
                        <td>
                            <input type="text" id="dog-xexun-imei" name="xexun_imei" class="regular-text" pattern="[0-9]{15}" maxlength="15">
                            <p class="description">IMEI-nummer på Xexun GPS-enheten (15 siffer). Finn det på enheten eller i appen.</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" id="dog-submit-btn" class="button button-primary">Lagre hund</button>
                    <button type="button" class="button button-primary cancel-btn">Avbryt</button>
                </p>
            </form>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    const modal = $('#dog-modal');
    let editingDogId = null;
    const sessionsFrontendUrl = '<?php 
        $sessions_id = (int) get_option('blodspor_page_sessions');
        $sessions_link = $sessions_id ? get_permalink($sessions_id) : home_url('/blodspor-okter');
        echo esc_url($sessions_link);
    ?>';
    
    // Vis/skjul IMEI-felt basert på GPS-kilde
    $('#dog-gps-source').change(function() {
        if ($(this).val() === 'xexun') {
            $('#xexun-imei-row').show();
            $('#dog-xexun-imei').prop('required', true);
        } else {
            $('#xexun-imei-row').hide();
            $('#dog-xexun-imei').prop('required', false);
        }
    });
    
    // Vis modal
    $('#add-dog-btn').click(function() {
        $('#dog-form')[0].reset();
        editingDogId = null;
        $('#dog-modal-title').text('Registrer hund');
        $('#dog-submit-btn').text('Lagre hund');
        $('#dog-gps-source').val('phone').trigger('change');
        modal.show();
    });
    
    // Lukk modal
    $('.close, .cancel-btn').click(function() {
        modal.hide();
    });
    
    // Last inn hunder
    function loadDogs() {
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_dogs',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success) {
                displayDogs(response.data);
            }
        });
    }
    
    // Vis hunder
    function displayDogs(dogs) {
        if (dogs.length === 0) {
            $('#dogs-list').html('<p>Ingen hunder registrert ennå. Klikk på "Registrer ny hund" for å komme i gang.</p>');
            return;
        }
        
        let html = '<div class="dogs-grid">';
        dogs.forEach(function(dog) {
            const age = dog.birth_date ? calculateAge(dog.birth_date) : 'Ukjent alder';
            const levelText = {
                'beginner': 'Nybegynner',
                'intermediate': 'Viderekommen',
                'advanced': 'Avansert'
            }[dog.training_level] || dog.training_level;
            
            html += `
                <div class="dog-card">
                    <h3>🐕 ${dog.name}</h3>
                    <p><strong>Rase:</strong> ${dog.breed || 'Ikke oppgitt'}</p>
                    <p><strong>Alder:</strong> ${age}</p>
                    <p><strong>Nivå:</strong> ${levelText}</p>
                    ${dog.notes ? '<p><em>' + dog.notes + '</em></p>' : ''}
                    <div class="dog-actions">
                        <a href="${sessionsFrontendUrl}?dog_id=${dog.id}" class="button button-primary">Se økter</a>
                        <button class="button button-primary edit-dog" data-id="${dog.id}" data-dog='${JSON.stringify(dog).replace(/\"/g, '&quot;')}'>Rediger</button>
                        <button class="button button-primary delete-dog" data-id="${dog.id}">Slett</button>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        
        $('#dogs-list').html(html);
    }
    
    // Beregn alder
    function calculateAge(birthDate) {
        const birth = new Date(birthDate);
        const today = new Date();
        let years = today.getFullYear() - birth.getFullYear();
        let months = today.getMonth() - birth.getMonth();
        
        if (months < 0) {
            years--;
            months += 12;
        }
        
        return `${years} år, ${months} måneder`;
    }
    
    // Klikk på rediger
    $(document).on('click', '.edit-dog', function() {
        const dog = $(this).data('dog');
        editingDogId = $(this).data('id');
        $('#dog-name').val(dog.name || '');
        $('#dog-breed').val(dog.breed || '');
        $('#dog-birth-date').val(dog.birth_date || '');
        $('#dog-level').val(dog.training_level || 'beginner');
        $('#dog-notes').val(dog.notes || '');
        $('#dog-gps-source').val(dog.gps_source || 'phone').trigger('change');
        $('#dog-xexun-imei').val(dog.xexun_imei || '');
        $('#dog-modal-title').text('Rediger hund');
        $('#dog-submit-btn').text('Oppdater hund');
        modal.show();
    });

    // Lagre/oppdater hund
    $('#dog-form').submit(function(e) {
        e.preventDefault();
        
        const dogData = {
            name: $('#dog-name').val(),
            breed: $('#dog-breed').val(),
            birth_date: $('#dog-birth-date').val(),
            training_level: $('#dog-level').val(),
            notes: $('#dog-notes').val(),
            gps_source: $('#dog-gps-source').val(),
            xexun_imei: $('#dog-xexun-imei').val()
        };
        const action = editingDogId ? 'blodspor_update_dog' : 'blodspor_create_dog';
        const payload = {
            action: action,
            nonce: blodsporData.nonce,
            dog: dogData
        };
        if (editingDogId) { payload.dog_id = editingDogId; }

        $.post(blodsporData.ajax_url, payload, function(response) {
            if (response.success) {
                modal.hide();
                loadDogs();
                alert(editingDogId ? 'Hund oppdatert!' : 'Hund registrert!');
            } else {
                alert('Feil: ' + response.data);
            }
        });
    });

    // Slett hund
    $(document).on('click', '.delete-dog', function() {
        const id = $(this).data('id');
        if (!confirm('Er du sikker på at du vil slette denne hunden? Dette kan ikke angres.')) {
            return;
        }
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_delete_dog',
            nonce: blodsporData.nonce,
            dog_id: id
        }, function(response) {
            if (response.success) {
                loadDogs();
                alert('Hund slettet');
            } else {
                alert('Feil: ' + response.data);
            }
        });
    });
    
    // Last inn ved oppstart
    loadDogs();
});
</script>
