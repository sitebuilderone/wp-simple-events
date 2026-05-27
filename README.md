# WP Simple Events

Simple WordPress events plugin for Offline Dating Events.

## Content Types

- `Singles Events` custom post type
  - Archive URL: `/singles-events/`
  - Single event URL: `/singles-events/event-slug/`
  - Supports title, editor description, featured image, excerpt, event date/time, venue, and ticket URL.
- `Singles Event Locations` taxonomy
  - Location URL: `/singles-event-locations/location-slug/`
  - Supports location name, logo/featured image, address, and Google Map URL or iframe embed.

After activating the plugin, visit **Settings > Permalinks** once if the new URLs do not appear immediately.

## Shortcodes

### Featured event card

Use `[ode_featured_event_card]` to render the homepage featured event card with the countdown timer. By default, it uses the soonest upcoming published Singles Event. If one or more upcoming events are checked as featured, it uses the soonest upcoming featured event instead.

To feature an event, edit the Singles Event and check **Feature this event on the homepage card** in the Event Details box.

Basic usage:

```text
[ode_featured_event_card]
```

Example with one auto-filled field overridden:

```text
[ode_featured_event_card time="6:30 PM - 9:45 PM"]
```

Example with a specific event:

```text
[ode_featured_event_card event_id="738"]
```

Example with manual event details:

```text
[ode_featured_event_card
  source="manual"
  countdown="2026-05-20T18:30:00"
  image_id="738"
  title="35+ Singles Speed Dating · Abbotsford"
  date="Wednesday, May 20, 2026"
  time="6:30 PM — 9:45 PM"
  location="Trading Post Brewing · 3058 Gladwin Rd"
  button_url="https://www.eventbrite.ca/e/35-speed-dating-trading-post-abbotsford-may-20-tickets-1988692267105?aff=website"
]
```

Available attributes: `source`, `event_id`, `countdown`, `image_id`, `image_url`, `image_alt`, `eyebrow`, `title`, `date`, `time`, `location`, `button_text`, `button_url`, and `caption`.
