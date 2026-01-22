<div class="wrap blodspor-wrap">
    <h1>Blodspor Trening Dashboard</h1>
    
    <div class="blodspor-dashboard">
        <div class="dashboard-cards">
            <div class="dashboard-card">
                <div class="card-icon">🐕</div>
                <div class="card-content">
                    <h3>Mine Hunder</h3>
                    <p class="card-number" id="dogs-count">-</p>
                    <a href="<?php echo admin_url('admin.php?page=blodspor-dogs'); ?>" class="button button-primary">Administrer</a>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="card-icon">🗺️</div>
                <div class="card-content">
                    <h3>Mine Spor</h3>
                    <p class="card-number" id="trails-count">-</p>
                    <a href="<?php echo admin_url('admin.php?page=blodspor-trails'); ?>" class="button button-primary">Se spor</a>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="card-icon">📊</div>
                <div class="card-content">
                    <h3>Treningsøkter</h3>
                    <p class="card-number" id="sessions-count">-</p>
                    <a href="<?php echo admin_url('admin.php?page=blodspor-sessions'); ?>" class="button button-primary">Se økter</a>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="card-icon">📋</div>
                <div class="card-content">
                    <h3>Treningsprogram</h3>
                    <p class="card-description">Se anbefalte treningsprogrammer</p>
                    <a href="<?php echo admin_url('admin.php?page=blodspor-programs'); ?>" class="button button-primary">Se program</a>
                </div>
            </div>
        </div>
        
        <div class="dashboard-section">
            <h2>Siste aktivitet</h2>
            <div id="recent-activity">
                <p>Laster...</p>
            </div>
        </div>
        
        <div class="dashboard-section">
            <h2>Hurtigstart</h2>
            <div class="quickstart-buttons">
                <a href="<?php echo admin_url('admin.php?page=blodspor-dogs'); ?>" class="button button-primary button-hero">
                    <span class="dashicons dashicons-plus"></span> Registrer ny hund
                </a>
                <a href="<?php echo admin_url('admin.php?page=blodspor-trails'); ?>" class="button button-primary button-hero">
                    <span class="dashicons dashicons-location-alt"></span> Legg nytt spor
                </a>
                <a href="<?php echo admin_url('admin.php?page=blodspor-sessions'); ?>" class="button button-primary button-hero">
                    <span class="dashicons dashicons-controls-play"></span> Start treningsøkt
                </a>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Last inn dashboard-data
    function loadDashboardData() {
        // Hent antall hunder
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_dogs',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success) {
                $('#dogs-count').text(response.data.length);
            }
        });
        
        // Hent antall spor
        $.post(blodsporData.ajax_url, {
            action: 'blodspor_get_trails',
            nonce: blodsporData.nonce
        }, function(response) {
            if (response.success) {
                $('#trails-count').text(response.data.length);
            }
        });
    }
    
    loadDashboardData();
});
</script>
