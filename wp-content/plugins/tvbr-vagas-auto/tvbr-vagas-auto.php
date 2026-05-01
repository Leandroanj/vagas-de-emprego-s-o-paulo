<?php
/**
 * Plugin Name: TemosVagasBR - Publicador Automático de Vagas
 * Description: Publica vagas automaticamente usando WP-Cron, com suporte a feed RSS e endpoint JSON.
 * Version: 1.0.0
 * Author: TemosVagasBR
 * Text Domain: tvbr-vagas-auto
 */

if (!defined('ABSPATH')) {
    exit;
}

define('TVBR_VAGAS_AUTO_VERSION', '1.0.0');
define('TVBR_VAGAS_AUTO_FILE', __FILE__);
define('TVBR_VAGAS_AUTO_PATH', plugin_dir_path(__FILE__));

require_once TVBR_VAGAS_AUTO_PATH . 'includes/class-tvbr-vagas-auto.php';

register_activation_hook(TVBR_VAGAS_AUTO_FILE, ['TVBR_Vagas_Auto', 'activate']);
register_deactivation_hook(TVBR_VAGAS_AUTO_FILE, ['TVBR_Vagas_Auto', 'deactivate']);

TVBR_Vagas_Auto::instance();
