<?php
/**
 * Export only booking-offers configuration; preserve unrelated local changes.
 * Run after enabling the module: ddev exec drush php:script scripts/maintenance/lkb-offers-config.php
 */

use Drupal\Core\Config\FileStorage;

require_once DRUPAL_ROOT . '/modules/custom/lkb_booking_offers/lkb_booking_offers.install';
lkb_booking_offers_install_navigation();
$source = \Drupal::service('config.storage');
$destination = new FileStorage(DRUPAL_ROOT . '/sync');
foreach ($source->listAll() as $name) {
  if (str_contains($name, 'booking_offer') || str_contains($name, 'field_offer_') || $name === 'core.entity_view_mode.node.offer_teaser' || $name === 'core.base_field_override.node.booking_offer.status' || $name === 'block.block.lkb11_blackfriday') {
    $destination->write($name, $source->read($name));
    print $name . PHP_EOL;
  }
}
// Merge only the new module into the committed extension list.
$extensions = $destination->read('core.extension');
$extensions['module']['lkb_booking_offers'] = 0;
asort($extensions['module']);
$destination->write('core.extension', $extensions);
