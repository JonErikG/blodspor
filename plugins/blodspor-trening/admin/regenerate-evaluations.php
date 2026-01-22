<?php
/**
 * Admin page for regenerating AI evaluations
 */

// Sikkerhet
if (!defined('ABSPATH') || !current_user_can('manage_options')) {
    die('Du må være administrator');
}

require_once(BLODSPOR_PLUGIN_DIR . 'includes/class-blodspor-gemini.php');
require_once(BLODSPOR_PLUGIN_DIR . 'includes/class-blodspor-analysis.php');

global $wpdb;
$sessions_table = $wpdb->prefix . 'training_sessions';
$dogs_table = $wpdb->prefix . 'dogs';

// Hent alle økter med AI-evalueringer (uansett lengde) for regenerering
$sessions_to_fix = $wpdb->get_results("
    SELECT s.id, s.user_id, d.name as dog_name, s.session_date, 
           CHAR_LENGTH(s.ai_evaluation) as eval_length,
           s.ai_evaluation
    FROM $sessions_table s
    LEFT JOIN $dogs_table d ON s.dog_id = d.id
    WHERE s.completed = 1 AND (
        s.ai_evaluation IS NOT NULL AND 
        s.ai_evaluation != ''
    )
    ORDER BY CHAR_LENGTH(s.ai_evaluation) ASC, s.session_date DESC
    LIMIT 50
");

?>
<div class="wrap">
    <h1>🔄 Regenerer AI-Evalueringer</h1>
    
    <?php if (empty($sessions_to_fix)) : ?>
        <div class="notice notice-success">
            <p>✅ Alle økter har komplette AI-evalueringer!</p>
        </div>
    <?php else : ?>
        <p>Fant <?php echo count($sessions_to_fix); ?> økter som trenger oppdatering:</p>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Hund</th>
                    <th>Dato</th>
                    <th>Nåværende Eval Lengde</th>
                    <th>Handling</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sessions_to_fix as $session) : ?>
                    <tr>
                        <td><?php echo $session->id; ?></td>
                        <td><?php echo htmlspecialchars($session->dog_name); ?></td>
                        <td><?php echo $session->session_date; ?></td>
                        <td>
                            <?php echo $session->eval_length ?? 0; ?> tegn
                            <?php if ($session->eval_length && $session->eval_length < 1000) : ?>
                                <br><small style="color: orange;">(for kort/ufullstendig)</small>
                            <?php elseif (!$session->eval_length) : ?>
                                <br><small style="color: red;">(mangler)</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="button regenerate-btn" data-session-id="<?php echo $session->id; ?>">
                                🔄 Regenerer
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <script>
        jQuery(document).ready(function($) {
            console.log('Regenerate AI script loaded');
            console.log('ajaxurl:', typeof ajaxurl !== 'undefined' ? ajaxurl : 'undefined');
            
            $('.regenerate-btn').click(function(e) {
                e.preventDefault();
                const $btn = $(this);
                const sessionId = $btn.data('session-id');
                
                console.log('Regenerate clicked for session:', sessionId);
                
                if (typeof ajaxurl === 'undefined') {
                    alert('AJAX URL ikke tilgjengelig');
                    return;
                }
                
                $btn.prop('disabled', true).text('⏳ Genererer...');
                
                const data = {
                    action: 'blodspor_generate_ai_evaluation',
                    nonce: '<?php echo wp_create_nonce('blodspor_nonce'); ?>',
                    session_id: sessionId
                };
                
                console.log('Sending AJAX request:', data);
                
                $.ajax({
                    type: 'POST',
                    url: ajaxurl,
                    data: data,
                    dataType: 'json',
                    success: function(response) {
                        console.log('Response:', response);
                        if (response.success) {
                            $btn.closest('tr').find('td:nth-child(4)').html('✔️ regenerert<br><small style="color: green;">lagrer ny AI-evaluering</small>');
                            $btn.text('✅ Ferdig').css('color', 'green');
                        } else {
                            alert('Feil: ' + (response.data || 'Ukjent feil'));
                            $btn.prop('disabled', false).text('🔄 Regenerer');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX error:', {xhr: xhr, status: status, error: error});
                        alert('AJAX-feil: ' + error + '\n\nSvar: ' + xhr.responseText);
                        $btn.prop('disabled', false).text('🔄 Regenerer');
                    }
                });
            });
        });
        </script>
    <?php endif; ?>
</div>
