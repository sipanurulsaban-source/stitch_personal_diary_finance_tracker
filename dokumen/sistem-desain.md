---
name: "Craft — Blush Paper & Charcoal"
description: "Warm, editorial diary and personal finance design system built on a soft blush-ivory paper ground, peach-rose surfaces, and charcoal ink."
---

## Overview

Craft is a calm, intimate personal journal and daily finance companion designed for Indonesian users on both desktop browsers (XAMPP/web) and mobile devices. The visual language draws from tactile blush stationery: an airy `#FFF5F5` paper canvas, warm `#F7D6D0` peach-blush prompt and summary surfaces, `#E2B4BD` dusty-rose accents, and grounded `#4A4A4A` charcoal ink. The interface feels quiet, unhurried, and personal—putting daily reflection first while keeping income and expense tracking effortlessly within reach.

## Colors

The palette preserves the four-color Color Hunt stationery swatch verbatim (`#FFF5F5`, `#F7D6D0`, `#E2B4BD`, `#4A4A4A`) and pairs it with deep rosewood and sage/rose financial status tones that clear WCAG AA 4.5:1 contrast.

- **Blush Ivory (`#FFF5F5`):** Primary page canvas, evoking warm cotton paper.
- **Peach Blush (`#F7D6D0`):** Secondary surface for daily prompt cards, active filter chips, and soft highlights.
- **Dusty Rose (`#E2B4BD`):** Signature brand accent for primary containers, tag pills, and reminder badges.
- **Charcoal Ink (`#4A4A4A`):** Primary body and heading text, softer and warmer than pure black.
- **Income & Expense:** Deep sage (`#0E5134`) for pemasukan and deep rose-crimson (`#832235`) for pengeluaran, paired with soft tinted containers.

```yaml
colors:
  blush-ivory: "#FFF5F5"
  peach-blush: "#F7D6D0"
  dusty-rose: "#E2B4BD"
  charcoal-ink: "#4A4A4A"
  income: "#0E5134"
  income-container: "#CFEACE"
  on-income-container: "#0A200F"
  expense: "#832235"
  expense-container: "#FFDADC"
  on-expense-container: "#400010"
  light:
    surface: "#FFF5F5"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#FFFBFF"
    surface-container: "#F7D6D0"
    surface-container-high: "#FFEDE9"
    on-surface: "#4A4A4A"
    on-surface-variant: "#685B5D"
    primary: "#5F3D45"
    on-primary: "#FFFFFF"
    primary-container: "#E2B4BD"
    on-primary-container: "#2E131A"
    secondary: "#715954"
    on-secondary: "#FFFFFF"
    secondary-container: "#F7D6D0"
    on-secondary-container: "#291714"
    outline: "#9C8D8F"
    outline-variant: "#EAE0E0"
```

## Typography

A soft, friendly, yet clean pairing: **Nunito** brings gentle rounded warmth to diary titles, daily prompts, and page headings; **Lato** keeps form controls, navigation, and body copy crisp and effortless to read; **Spline Sans Mono** formats Rupiah currency figures, `#tag` labels, and timestamps with `tabular-nums` precision.

```yaml
typography:
  display-lg:
    fontFamily: "Nunito"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 44px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Nunito"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Nunito"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Nunito"
    fontSize: 22px
    fontWeight: 700
    lineHeight: 28px
    letterSpacing: 0px
  title-lg:
    fontFamily: "Lato"
    fontSize: 18px
    fontWeight: 700
    lineHeight: 26px
    letterSpacing: 0px
  title-md:
    fontFamily: "Lato"
    fontSize: 16px
    fontWeight: 700
    lineHeight: 24px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Lato"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 26px
    letterSpacing: 0px
  body-md:
    fontFamily: "Lato"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Lato"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-sm:
    fontFamily: "Lato"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  mono-md:
    fontFamily: "Spline Sans Mono"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0px
  mono-sm:
    fontFamily: "Spline Sans Mono"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
```

## Layout & Spacing

Desktop uses a **Fixed-Max-Width Grid** (`1200px` max) with a 12-column split: 7 columns for the primary diary writing & timeline stream, and 5 columns for the integrated daily finance tracker and reminder status. Mobile (`390px`) collapses to a **Fluid Single-Column** flow with a sticky top bar and bottom navigation/tab switcher between Diary and Keuangan. All spacing follows a strict `4px` / `8px` rhythm.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 40px
  page-margin: 20px
```

## Elevation & Depth

Hierarchy relies on **tonal paper layering** and **low-contrast ghost borders** (`outline-variant` `#EAE0E0`) rather than heavy drop shadows. Elevated writing cards sit on `surface-container-lowest` (`#FFFFFF`) over the `surface` (`#FFF5F5`) canvas, while daily prompts and finance summaries nest in `surface-container` (`#F7D6D0`) or `surface-container-high` (`#FFEDE9`) with a soft `1px` border.

## Shapes

Soft, approachable stationery corners: `12px` (`md`) for inputs and small cards, `16px` (`lg`) for main diary and finance cards, and `full` (`9999px`) for `#tag` chips, filter pills, and primary action buttons.

```yaml
rounded:
  sm: 6px
  DEFAULT: 10px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Transitions are gentle and paper-like—quick enough (`120ms`) for tag filtering and tab switches, and smoothly decelerating (`240ms`) when the 21:00 reminder banner or modal appears.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 240ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 160ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of voice:** Warm, encouraging, and conversational Indonesian ("Waktunya mengisi diary Craft hari ini!", "Cerita hari ini belum ditulis", "Acak Pemantik"). Avoid robotic or overly formal banking jargon.
- **Capitalisation:** Sentence case for prompts, buttons, and diary headings; lowercase `#tag` chips (`#kerja`, `#liburan`, `#syukur`).
- **Action labels:** Clear verb-noun Indonesian labels (`Simpan Cerita`, `Catat Transaksi`, `Acak Pertanyaan`, `Aktifkan Pengingat 21:00`).
- **Numbers & dates:** Indonesian date format (`Sabtu, 5 Des 2026`) and Rupiah formatting (`Rp 150.000`) with `tabular-nums`.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Chip** → `@components/chip.html` — `chip-action`, `chip-input`, `chip-with-icon`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Tabs** → `@components/tabs.html` — `tabs-horizontal`, `tabs-with-icon`
