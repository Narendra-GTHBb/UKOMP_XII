---
name: Ocean Horizon SaaS
colors:
  surface: '#f8f9ff'
  surface-dim: '#c3dcfe'
  surface-bright: '#f8f9ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#eff4ff'
  surface-container: '#e5eeff'
  surface-container-high: '#dbe9ff'
  surface-container-highest: '#d2e4ff'
  on-surface: '#001d37'
  on-surface-variant: '#404752'
  inverse-surface: '#19324d'
  inverse-on-surface: '#eaf1ff'
  outline: '#707784'
  outline-variant: '#c0c7d4'
  surface-tint: '#0060aa'
  primary: '#005da6'
  on-primary: '#ffffff'
  primary-container: '#0076d0'
  on-primary-container: '#fdfcff'
  inverse-primary: '#a3c9ff'
  secondary: '#006688'
  on-secondary: '#ffffff'
  secondary-container: '#6fcffd'
  on-secondary-container: '#005775'
  tertiary: '#00685d'
  on-tertiary: '#ffffff'
  tertiary-container: '#008376'
  on-tertiary-container: '#f4fffb'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#d3e4ff'
  primary-fixed-dim: '#a3c9ff'
  on-primary-fixed: '#001c38'
  on-primary-fixed-variant: '#004882'
  secondary-fixed: '#c1e8ff'
  secondary-fixed-dim: '#74d1ff'
  on-secondary-fixed: '#001e2b'
  on-secondary-fixed-variant: '#004d67'
  tertiary-fixed: '#74f8e4'
  tertiary-fixed-dim: '#53dbc8'
  on-tertiary-fixed: '#00201c'
  on-tertiary-fixed-variant: '#005047'
  background: '#f8f9ff'
  on-background: '#001d37'
  surface-variant: '#d2e4ff'
typography:
  display-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 36px
    fontWeight: '700'
    lineHeight: 44px
    letterSpacing: -0.02em
  display-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 36px
    letterSpacing: -0.015em
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '600'
    lineHeight: 36px
    letterSpacing: -0.015em
  headline-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 22px
    fontWeight: '600'
    lineHeight: 30px
    letterSpacing: -0.01em
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: -0.01em
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '600'
    lineHeight: 24px
  body-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  body-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 16px
  label-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '600'
    lineHeight: 20px
    letterSpacing: 0.01em
  label-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.02em
  label-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 11px
    fontWeight: '700'
    lineHeight: 14px
    letterSpacing: 0.04em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  gutter-sm: 1rem
  margin: 2rem
  margin-sm: 1rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
---

## Brand & Style

The design system embodies a fresh, highly efficient, and modern SaaS aesthetic tailored for travel operators, booking coordinators, and hospitality managers. The visual tone balances enterprise-grade operational clarity with the aspirational, breezy spirit of travel. Interfaces should feel airy, luminous, and reassuringly precise.

The core visual style is modern corporate minimalism infused with ambient, atmospheric depth. It leverages crisp pure-white surface containers floating above a cool, tinted canvas, framed by refined hair-thin borders and soft maritime shadows. Dense operational data (itineraries, booking states, traveler manifests) is prioritized through sharp typographic hierarchy and structured informational tags, ensuring operational calm even under heavy analytical loads.

## Colors

The palette draws inspiration from coastal horizons, blending functional utilitarian tones with uplifting travel accents.

- **Primary Ocean Blue (`#1687E8`)**: Anchors critical workflows, active navigation items, high-priority CTAs, and interactive focal points.
- **Secondary Sky Blue (`#67C7F5`)**: Serves as a supporting interactive layer, progress indicators, range highlights, and soft focus states.
- **Accent Tropical Teal (`#19B6A4`)**: Applied to positive metrics, confirmed bookings, financial growth, and operational health signals.
- **Accent Sunshine Yellow (`#FFC857`)**: Reserved for attention states, pending approvals, VIP flags, and seasonal promotions.
- **Text Primary (`#19324D`)**: Deep maritime navy used for headings, data points, and body copy to provide superior contrast without the harshness of pure black.
- **Text Secondary (`#718096`)**: Balanced slate for metadata, table headers, labels, and helper copy.
- **Canvas & Surface**: Soft Cloud (`#F5F9FD`) provides an expansive background tone, while Pure White (`#FFFFFF`) isolates cards, modals, and toolbars.
- **Borders & Dividers (`#E4ECF4`)**: Subtle boundaries separating content blocks without visually cluttering dense table data.

## Typography

The typography leverages Plus Jakarta Sans across all layers. Its wide aperture, clean geometric curves, and friendly warmth maintain high legibility even in data-heavy table viewports and nested dashboard grids.

- **Numerics & Tabular Alignment**: Tabular lining figures (`tnum`) must be enforced across metric cards, pricing tables, passenger manifests, and currency displays.
- **Hierarchy & Weight Rules**: Strict contrast is maintained between `label-md`/`label-sm` (bold uppercase or medium metadata tags) and `body-md` content to prevent structural ambiguity.
- **Line Heights**: Kept tight yet readable to ensure table cells remain compact without sacrificing horizontal scanning cadence.

## Layout & Spacing

The layout runs on a fluid 12-column grid system resting within a dynamic application shell consisting of a collapsible persistent sidebar (fixed 260px desktop, collapsible to 72px) and a fluid workspace container.

- **Breakpoints**:
  - Desktop (`≥ 1280px`): 12-column grid, `2rem` page margins, `1.5rem` gutters.
  - Tablet (`768px – 1279px`): 8-column grid, `1.5rem` page margins, `1rem` gutters; navigation collapses into an overlay or icon bar.
  - Mobile (`< 768px`): 4-column grid, `1rem` page margins, `1rem` gutters; dashboard widgets reflow to single-column stacking.
- **Vertical Rhythm**: Built upon an 8px base grid (`0.5rem`). Micro elements use 4px (`0.25rem`) increments for inner badge paddings and inline iconography.

## Elevation & Depth

Visual depth is achieved through an ambient, multi-layered system that avoids harsh gray cast shadows. Instead, it employs cool, blue-tinted diffusion:

- **Level 0 (Flat Ground)**: Soft Cloud (`#F5F9FD`) base canvas. Flat table headers, search input backgrounds, and disabled states.
- **Level 1 (Card & Content Containers)**: Pure White (`#FFFFFF`) with a hair-thin border (`1px solid #E4ECF4`) and an ambient shadow (`0 2px 8px -2px rgba(25, 50, 77, 0.04), 0 1px 4px -1px rgba(25, 50, 77, 0.02)`).
- **Level 2 (Hover States, Floating Action Panels)**: Elevated surface with `0 8px 24px -4px rgba(22, 135, 232, 0.08), 0 4px 12px -2px rgba(25, 50, 77, 0.04)`.
- **Level 3 (Dropdowns, Popovers, Flyout Drawers)**: Pure White with `0 16px 36px -6px rgba(25, 50, 77, 0.12), 0 6px 16px -2px rgba(25, 50, 77, 0.06)`.
- **Level 4 (Modals & Overlays)**: Surface container layered above an overlay backdrop (`rgba(25, 50, 77, 0.40)`) with a blur of `4px` and shadow `0 24px 48px -12px rgba(25, 50, 77, 0.18)`.

## Shapes

The design system embraces balanced, friendly curvature with an intentional baseline:

- **Inputs, Buttons, and Micro Components**: 8px (`0.5rem`) for crisp interaction zones.
- **Cards, Modals, and Dashboard Panels**: 12px to 16px (`rounded-lg` to `rounded-xl`) to establish an approachable travel aesthetic without looking playful or childish.
- **Pills & Status Indicators**: Full circular radius (`9999px`) for quick-scan statuses, avatar enclosures, and flight leg badges.

## Components

### Buttons
- **Primary**: Solid `#1687E8` background, `#FFFFFF` text. Hover state shifts to `#1271C4` with a subtle elevation boost. 8px border-radius, `0 2px 4px rgba(22, 135, 232, 0.2)` shadow.
- **Secondary**: Soft Cloud `#F5F9FD` background, `#1687E8` text, and `#E4ECF4` border. Hover transitions to `#FFFFFF` with an active `#1687E8` border.
- **Tertiary/Ghost**: Transparent fill, `#718096` text, shifting to `#19324D` text and `#F5F9FD` background on hover.

### Status Chips & Badges
- Pill-shaped (`rounded-full`) with a height of 24px, 8px horizontal padding, and uppercase `label-sm` typography.
- **Confirmed / Paid**: Light emerald background (`#E8F8F5`), `#19B6A4` label and dot indicator.
- **Pending / In Review**: Light sunshine background (`#FFF8E7`), `#B28514` label.
- **Cancelled / Alert**: Light crimson background (`#FDE8E8`), `#E02424` label.
- **Draft / Inactive**: Soft slate background (`#EDF2F7`), `#718096` label.

### Form Inputs & Selectors
- Height: 40px for standard data inputs, 36px for dense table-filtering bars.
- Background: `#FFFFFF`, border: `1px solid #E4ECF4`, radius: `8px`.
- Active/Focus: Border transitions to `#1687E8` accompanied by a `0 0 0 3px rgba(22, 135, 232, 0.15)` focus ring.
- Placeholder copy uses `#718096`.

### Cards & Metrics Widgets
- Encapsulated in Pure White `#FFFFFF` with `16px` radius and `1px solid #E4ECF4`.
- Metric cards showcase a top row with an icon nested in a 40x40px rounded container (tinted with 10% opacity of primary or accent tones), followed by bold `display-lg` numbers and a trending pill badge.

### Data Tables
- Header row uses a neutral-tinted surface with `label-md` uppercase text in `#718096`.
- Data rows feature a crisp `1px solid #E4ECF4` divider line, alternating hover fill of `rgba(245, 249, 253, 0.6)`.
- Interactive actions (edit, download voucher, inspect itinerary) reveal on row hover or sit inside a persistent right-aligned quick-action column.

### Itinerary & Flight Leg Trackers
- Linear progression indicators utilizing thin 2px `#E4ECF4` connector lines anchored by 10px `#1687E8` solid nodes for layovers and transport hops, accented with destination metadata in `body-sm`.