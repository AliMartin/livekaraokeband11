<?php

namespace Drupal\lkb_booking_offers;

/**
 * Inclusive calendar dates in the offer editorial timezone.
 */
final class OfferWindow {

  public static function today(?int $timestamp = NULL): string {
    return (new \DateTimeImmutable('@' . ($timestamp ?? time())))
      ->setTimezone(new \DateTimeZone('Europe/London'))->format('Y-m-d');
  }

  public static function includes(?string $from, ?string $until, string $today): bool {
    return (!$from || $from <= $today) && (!$until || $until >= $today);
  }

}
