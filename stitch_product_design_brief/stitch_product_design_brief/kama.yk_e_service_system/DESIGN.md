---
name: kama.yk E-Service System
colors:
  surface: '#fff8f5'
  surface-dim: '#e8d7cc'
  surface-bright: '#fff8f5'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#fff1ea'
  surface-container: '#fdeae0'
  surface-container-high: '#f7e5da'
  surface-container-highest: '#f1dfd5'
  on-surface: '#231a14'
  on-surface-variant: '#4f453e'
  inverse-surface: '#392e28'
  inverse-on-surface: '#ffede4'
  outline: '#81756d'
  outline-variant: '#d3c4bb'
  surface-tint: '#745946'
  primary: '#200f03'
  on-primary: '#ffffff'
  primary-container: '#382314'
  on-primary-container: '#a88874'
  inverse-primary: '#e3bfa9'
  secondary: '#9d431b'
  on-secondary: '#ffffff'
  secondary-container: '#fe8c5e'
  on-secondary-container: '#732600'
  tertiary: '#001809'
  on-tertiary: '#ffffff'
  tertiary-container: '#002f18'
  on-tertiary-container: '#5e9c74'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#ffdcc6'
  primary-fixed-dim: '#e3bfa9'
  on-primary-fixed: '#2a1709'
  on-primary-fixed-variant: '#5a4130'
  secondary-fixed: '#ffdbce'
  secondary-fixed-dim: '#ffb599'
  on-secondary-fixed: '#370e00'
  on-secondary-fixed-variant: '#7e2c04'
  tertiary-fixed: '#b0f1c4'
  tertiary-fixed-dim: '#95d5a9'
  on-tertiary-fixed: '#00210f'
  on-tertiary-fixed-variant: '#0f5130'
  background: '#fff8f5'
  on-background: '#231a14'
  surface-variant: '#f1dfd5'
  primary-dark: '#23150A'
  primary-light: '#543821'
  accent-terracotta-hover: '#A54B24'
  surface-canvas: '#F9F6F0'
  surface-card: '#FFFFFF'
  surface-subtle: '#F0EAE1'
  text-muted: '#6E6259'
  status-open-text: '#2E6B47'
  status-open-bg: '#E8F4EC'
  status-open-border: '#C4E3CE'
  status-closed-text: '#A63228'
  status-closed-bg: '#FBEAE8'
  status-closed-border: '#F3C2BE'
  status-pending-text: '#8F6306'
  status-pending-accent: '#B88214'
  status-pending-bg: '#FFF3D6'
  status-special-bg: '#FEF6E7'
  status-special-border: '#FBE1A8'
  badge-highlight-bg: '#FDF1EB'
typography:
  headline-2xl:
    fontFamily: Plus Jakarta Sans
    fontSize: 32px
    fontWeight: '800'
    lineHeight: 40px
    letterSpacing: -0.02em
  headline-2xl-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 26px
    fontWeight: '800'
    lineHeight: 34px
    letterSpacing: -0.02em
  headline-xl:
    fontFamily: Plus Jakarta Sans
    fontSize: 24px
    fontWeight: '700'
    lineHeight: 32px
    letterSpacing: -0.015em
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 20px
    fontWeight: '700'
    lineHeight: 28px
    letterSpacing: -0.01em
  body-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
    letterSpacing: 0.0em
  body-md-medium:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '500'
    lineHeight: 24px
    letterSpacing: 0.0em
  body-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
    letterSpacing: 0.005em
  body-sm-semibold:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '600'
    lineHeight: 20px
    letterSpacing: 0.005em
  caption:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '500'
    lineHeight: 16px
    letterSpacing: 0.02em
  price-md:
    fontFamily: JetBrains Mono
    fontSize: 16px
    fontWeight: '700'
    lineHeight: 20px
    letterSpacing: 0.0em
  price-sm:
    fontFamily: JetBrains Mono
    fontSize: 13px
    fontWeight: '600'
    lineHeight: 18px
    letterSpacing: 0.0em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1rem
  gutter-desktop: 1.5rem
  margin: 1rem
  margin-tablet: 1.5rem
  margin-desktop: 2.5rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
  space-2xl: 3rem
  space-3xl: 4rem
---

## Brand & Style

The design system embodies the sensory calm of an independent artisanal coffee sanctuary situated in Tegalpanggung, Yogyakarta. Rooted in the editorial restraint of Kyoto and slow-lifestyle publications like Kinfolk and Monocle, the visual language balances human warmth with operational precision. It is earthy, grounded, tactile, and community-first. 

### Aesthetic Philosophy
- **Artisanal Grounded Minimalism**: Natural materials meet sharp editorial typography. The system strips away the sterile, synthetic sheen of generic SaaS products in favor of warm steamed milk canvases, fired Danurejan clay accents, and deep roasted espresso tones.
- **Extreme Sunlight Legibility**: Designed to perform under bright tropical daylight during outdoor porch visits. High-contrast typography pairs with warm paper backgrounds to prevent screen glare and eye fatigue.
- **Anti-Patterns & Directives**:
  - Strictly no electric blues, synthetic purples, or neon tech gradients.
  - Zero use of pure cold black (`#000000`). All dark values derive from roasted coffee bean hues.
  - Zero use of sterile pure white (`#FFFFFF`) for page-level canvases; warm parchment and steamed milk tones govern the environment, reserving pure white strictly for elevated foreground card surfaces.

## Colors

The palette is derived directly from the physical materials of the coffee bar: deep espresso extractions, fired Danurejan terracotta brick, steamed whole milk, and aged parchment paper.

### Palette Roles & Application
- **Primary (`#382314` - Deep Roasted Espresso)**: Represents foundational brand identity, editorial headings, desktop administrative navigation backdrops, and secondary button fills.
- **Secondary (`#C25E34` - Fired Terracotta)**: The dedicated interactive CTA driver, high-priority promotional triggers, Best Seller markers, and the intelligent AI assistant icon glow.
- **Tertiary (`#2E6B47` - Sage / Forest Reserve)**: Communicates open operational state, verified availability, and confirmed administrative approvals.
- **Neutral Canvas & Surfaces**: 
  - `surface-canvas` (`#F9F6F0`): Warm steamed oat milk base for all public page viewports.
  - `surface-card` (`#FFFFFF`): Applied strictly to floating cards, active form fields, and elevated menu items to create organic layered separation over the parchment canvas.
  - `surface-subtle` (`#F0EAE1`): Structural divider lines, inactive tabs, table borders, and warm shimmer skeleton loading states.
- **Text Tiers**:
  - Primary text (`#211812`): Roasted bean charcoal, delivering a comfortable 12.8:1 daylight contrast ratio against canvas.
  - Secondary text (`#6E6259`): Fine coffee-ground gray for origin tasting notes, timestamps, and secondary metadata.

## Typography

The typographical framework couples geometric, high-clarity humanist sans-serif headings with a technical monospaced engine for financial and operational transparency.

- **Primary & Display (`Plus Jakarta Sans`)**: Clean, contemporary, and warmly proportioned. Heavy weights (700 and 800) supply an editorial boutique magazine atmosphere, while medium and regular cuts maintain uncompromised readability in menu descriptions and operational reports.
- **Numerical & Financial Engine (`JetBrains Mono`)**: Mandatory for all Indonesian Rupiah pricing, bar inventory quantities, and queue time displays. Tabular numerical figures prevent layout shifts during live data re-renders and reinforce artisanal technical precision (e.g., `Rp 18.000`).
- **Information Clarity Rule**: Missing or unconfirmed pricing must never display as `Rp 0`. Render instead using `caption` styled as a warning pill stating *"Konfirmasi di Bar"*.

## Layout & Spacing

A strict 8pt grid rhythm underpins all spacial decisions, aligning public self-service catalogs and administrative split-screens to harmonious multiples of 4px and 8px.

### Responsive Breakpoints & Grids
- **Mobile (<640px)**: 4-column fluid layout with `16px` margins and `16px` gutters. Product cards stack vertically or in a dense 2-column layout (approx. 165px wide) optimized for one-handed thumb interaction. Touch targets strictly respect a `48px x 48px` minimum bounding box.
- **Tablet (640px - 1023px)**: 8-column layout with `24px` margins. Product catalogs adapt to a balanced 3-column presentation.
- **Desktop (>=1024px)**: 12-column layout with `40px` margins and `24px` gutters. Supports split-screen administrative views: a fixed 260px Espresso sidebar on the left, an asymmetric 60% operational control panel in the center, and a 40% real-time approval activity audit trail on the right. Maximum content container width is capped at 1280px to preserve editorial proportions.

## Elevation & Depth

Visual hierarchy prioritizes tactile paper layering over artificial drop shadows. Rather than using neutral black or cold gray shadows, all elevations rely on warm coffee-tinted ambient diffuse shadows (`rgba(56, 35, 20, ...)`), evoking warm parchment sheets stacked upon dark polished teakwood.

### Depth Levels
- **Level 0 (Flat / Canvas)**: Page background canvas (`#F9F6F0`). Used for ambient screen surface and inactive structural borders.
- **Level 1 (Card / Menu Tile)**: White paper surface (`#FFFFFF`) sitting over canvas.
  - Shadow: `0px 2px 8px rgba(56, 35, 20, 0.06), 0px 1px 2px rgba(56, 35, 20, 0.04)`.
  - Border: 1px hairline border in `color-surface-subtle` (`#F0EAE1`).
- **Level 2 (Floating Action & Overlays)**: AI Assistant floating pill, context popovers, and sticky header bars.
  - Shadow: `0px 12px 24px -4px rgba(56, 35, 20, 0.12), 0px 4px 8px rgba(56, 35, 20, 0.04)`.
- **Focus Elevation**: Inset/outset focus rings use high-visibility Terracotta (`0px 0px 0px 3px rgba(194, 94, 52, 0.35)`) with an offset of 2px.
- **Backdrop Diffusion**: Sticky headers utilize `#F9F6F0` at 90% opacity paired with a 12px blur, allowing warm coffee colors to subtly diffuse beneath as the user scrolls.

## Shapes

The geometric system marries grounded rectangular strength with organic softened edges:

- **Base Radius (`radius-md` = 12px / Level 2)**: The universal default for interactive buttons, text input fields, and menu card image containers.
- **Micro Radius (`radius-sm` = 6px)**: Reserved for compact metadata badges, status tags, and tabular numerical labels.
- **Macro Radius (`radius-lg` = 20px)**: Reserved for hero cards, modal bottom sheets on mobile, and the floating AI Assistant chat window.
- **Full Radius (`radius-full` = 9999px)**: Applied exclusively to status indicator pills, quick prompt category filter chips, barista profile avatars, and floating trigger launchers.

## Components

### 1. Buttons (`AppButton`)
- **Primary (Terracotta)**: Background `#C25E34`, text `#FFFFFF`, rounded 12px. Hover: `#A54B24`. Active focus ring: 3px Terracotta tint. Used for primary CTAs ("Pesan Sekarang", "Kirim Pengajuan").
- **Secondary (Espresso)**: Background `#382314`, text `#FFFFFF`, rounded 12px. Hover: `#23150A`. Used for administrative actions and primary backoffice commands.
- **Outline**: Background transparent, border 1.5px solid `#382314`, text `#382314`. Hover: `#F0EAE1`.
- **Ghost**: Background transparent, text `#382314`. Hover: `#F0EAE1`.
- **Danger**: Background `#A63228`, text `#FFFFFF`. Hover: `#8C271F`. Used for order cancellation and menu item deactivation.
- **Button Heights**: `sm` (32px), `md` (44px), `lg` (52px).

### 2. Status Pills (`StatusPill`)
Pill-shaped badges (`rounded-full`, padding 4px 12px, font size 12px semi-bold):
- **Open (Kedai Buka)**: Text `#2E6B47`, background `#E8F4EC`, border 1px solid `#C4E3CE`. Accompanied by a 6px pulsing green dot.
- **Closed (Kedai Tutup)**: Text `#A63228`, background `#FBEAE8`, border 1px solid `#F3C2BE`.
- **Special Hours**: Text `#B88214`, background `#FEF6E7`, border 1px solid `#FBE1A8`.
- **Pending Owner Approval**: Text `#8F6306`, background `#FFF3D6`, border 1px solid `#FBE1A8`. Accompanied by an hourglass icon.
- **Best Seller**: Text `#C25E34`, background `#FDF1EB`, border 1px solid rgba(194, 94, 52, 0.2).

### 3. Menu Item Card (`ProductCard`)
- Container: Surface `#FFFFFF`, border 1px solid `#F0EAE1`, radius 20px, shadow `shadow-card`, padding 16px.
- Media: 1:1 square authentic photography container with 12px radius. When marked out-of-stock, opacity reduces to 60% with a 40% grayscale filter, overlaid with a centered "Habis" badge.
- Content Anatomy: Top row with category tag and status pill; item title in 20px bold Plus Jakarta Sans; two-line ingredient/composition note in 14px text `#6E6259`; bottom row displaying price in bold 16px JetBrains Mono (`Rp 18.000`) and a compact round add/action trigger.

### 4. Form Inputs & Controls
- **Input Fields**: Background `#FFFFFF`, border 1px solid `#F0EAE1`, radius 12px, height 48px, horizontal padding 16px. Focus state: border `#C25E34` with 3px halo `rgba(194, 94, 52, 0.25)`.
- **Checkboxes & Radios**: 20px square/circle with a 1.5px border `#382314`. Checked state: filled with Terracotta `#C25E34` and a white check icon.

### 5. Floating AI Assistant Trigger (`AIAssistantTrigger`)
- A floating pill pinned at `bottom-6 right-4` (`z-40`).
- Background: Linear gradient from `#382314` (Deep Espresso) to `#543821` (Warm Timber). Text: `#FFFFFF` (14px medium).
- Icon: Sparkle robot in Terracotta `#C25E34`.
- Elevation: `shadow-floating`.
- Behavioral Rule: Automatically translates down or hides when the mobile software keyboard is triggered to maintain tap ergonomics.

### 6. Approval Diff Card (`ApprovalDiffCard`)
- Dedicated Owner dashboard component comparing pending live updates:
- Container: Surface `#FFFFFF`, border 1px solid `#F0EAE1`, radius 16px, padding 20px.
- Left Column (Current Baseline): Subtle red tint `#FBEAE8` border with strikethrough labels indicating prior prices or operating hours.
- Right Column (Proposed AI/Barista Change): Fresh green tint `#E8F4EC` border displaying proposed values.
- Action Footer: Two-button split with "Tolak Perubahan" (Ghost Outline) and "Setujui & Publikasikan" (Primary Terracotta).