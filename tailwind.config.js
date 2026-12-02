import forms from '@tailwindcss/forms'
import typography from '@tailwindcss/typography'
import logical from 'tailwindcss-logical'

/**
 * Sizdah design tokens — extracted verbatim from Figma variables.
 * Source: file v1l4ANft5Wtb8wPThyP7P9, page "User Interface" (0:1).
 * Read via Figma MCP `get_variable_defs` on node 268:2962 (canonical dark Home).
 *
 * Do not hand-edit values here — if the design changes, re-read the variables
 * and regenerate. Every value below maps 1:1 to a named Figma variable.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
  content: [
    './resources/views/**/*.blade.php',
    './resources/views/site/models/**/*.php',
    './resources/js/**/*.{js,ts,vue}',
    './app/Filament/**/*.php',
    './vendor/filament/**/*.blade.php',
  ],

  darkMode: 'class',

  theme: {
    // The file ships desktop frames at 1440 only — no tablet frames exist.
    // sm/md/lg behaviour is derived; see FIGMA/state.json.
    screens: {
      xs: '480px',
      sm: '640px',
      md: '768px',
      lg: '1024px',
      xl: '1280px',
      '2xl': '1440px',
    },

    extend: {
      colors: {
        /*
         | Figma "Yellow/*". Yellow/1000 is the brand accent used for CTAs,
         | eyebrow dots, numerals and rules. The lighter steps are surfaces
         | (Yellow/50 and /200 back the one cream section on Home).
         |
         | 100 and 300 added 2026-09-04 (PARITY Phase 1). Both are real Figma
         | variables; they were missed because `get_variable_defs` only returns
         | the variables a QUERIED NODE uses — neither appears on Home
         | (268:2962), so a Home-only read reports them as non-existent.
         | Yellow/100 lives on the article share rail and insights showcase,
         | Yellow/300 on the article-meta chips and lead-magnet modal. Both
         | were hardcoded as arbitrary values before this.
         */
        brand: {
          DEFAULT: '#F8B937',
          primary: '#F8B937',
          50: '#FEFBF5',
          100: '#FFF8EB',
          200: '#FEF1D7',
          300: '#FDEAC3',
          600: '#FBD587',
          800: '#F9C75F',
          900: '#F9C04B',
          1000: '#F8B937',
        },

        /*
         | Figma "Black/*". ink-1000 is the page ground for every frame in the
         | file; the ramp above it carries borders, muted copy and card fills.
         */
        ink: {
          50: '#F3F3F3',
          100: '#E8E8E8',
          200: '#D0D0D0',
          300: '#B9B9B9',
          400: '#A1A1A1',
          500: '#8A8A8A',
          600: '#727272',
          700: '#5B5B5B',
          800: '#434343',
          900: '#2C2C2C',
          1000: '#141414',
        },

        // Figma "White" — an off-white, not #FFF. Body copy on dark.
        paper: '#F1F1F1',

        /*
         | Figma "gold/*" + "primary gold" — a WARM gold, distinct from the
         | "Yellow/*" (brand) ramp. #bd933b is used for hairline rules, small
         | accents and the price/eyebrow display colour; gold/100 and /200 are
         | the two cream surfaces. Missing from the earlier config; present in
         | live variables (13:2766, 308:4492).
         */
        gold: {
          DEFAULT: '#bd933b',
          100: '#F9F5EC',
          200: '#F2E9D8',
        },

        /*
         | Figma lowercase "black/*" — a WARM neutral ramp (green-tinted greys),
         | separate from the cool "Black/*" → `ink` ramp. The service/404 section
         | grounds sample as rgb(73,68,57), i.e. this warm family, not `ink`.
         | 1000 = Figma "primary black" #231f20 (warm near-black ground).
         */
        warm: {
          100: '#E9E9E9',
          200: '#D3D2D2',
          300: '#BDBCBD',
          500: '#918F90',
          600: '#7B7979',
          700: '#656363',
          800: '#4F4C4D',
          900: '#393637',
          1000: '#231f20',
        },

        /*
         | ---------------------------------------------------------------
         | RAW FILLS — *NOT* Figma variables. Keep this block separate.
         | ---------------------------------------------------------------
         | Every token above maps 1:1 onto a named Figma variable and carries
         | that variable's name. The two below do NOT: the designer used them
         | as literal fills and never promoted them to variables, so there is
         | no Figma name to copy and these names are OURS, chosen by role.
         |
         | They are tokens anyway (PARITY B7, 2026-09-04) because leaving them
         | as raw hex makes them indistinguishable, on the next pass, from a
         | colour somebody eyeballed. Naming them records that they were
         | measured against a specific node.
         |
         | Do not add to this block casually — a new entry here is a claim that
         | you checked `get_variable_defs` on the owning node and found no
         | variable. The real fix is upstream: see PARITY/REPORT.md → "برای
         | طراح" for the standing request to promote both to Figma variables.
         */
        'surface-raised': '#FDFCFA', // raw fill on 268:3032 and 553:7779
        'brand-pressed': '#f3b435', // raw fill on hover variant 537:5511
      },

      // Figma space0 … space96
      spacing: {
        0: '0px',
        1: '4px',
        2: '8px',
        3: '12px',
        4: '16px',
        6: '24px',
        8: '32px',
        10: '40px',
        12: '48px',
        16: '64px',
        24: '96px',
      },

      // Figma radiusXS / radiusSM / radiusMD / radiusLG / radiusROUND.
      // `xl` is not a Figma radius token — the contact cards (279:6409,
      // 279:6439) round on space24 instead, which is the only 24px corner in
      // the file. Kept named so it reads as deliberate.
      borderRadius: {
        xs: '4px',
        sm: '8px',
        md: '12px',
        lg: '16px',
        xl: '24px',
        round: '1000px',
      },

      // The contact cards and every form control outline on 3px, which is not
      // one of Tailwind's defaults.
      borderWidth: {
        3: '3px',
      },

      fontFamily: {
        /*
         | The Figma variables name "Peyda" for every FA text style. Peyda is
         | now licensed and self-hosted (public/fonts/peyda/, all 9 weights),
         | with Vazirmatn kept as the fallback (near-identical metrics — see
         | G8 in .figma-sync/GAPS.md). Latin copy uses Poppins.
         |
         | Lahzeh leads the Persian-facing stacks and takes nothing away from
         | them: its @font-face rules carry a `unicode-range` covering only the
         | digit blocks, so it claims the figures and hands every letter
         | straight back to Peyda / Maneli (G63). Leading is what makes it
         | work — a face further down the stack is only consulted for glyphs
         | the ones before it lack, and Peyda has digits of its own.
         |
         | `sans` is deliberately NOT one of them. It is the Latin stack that
         | app.blade.php puts on <html> for `font: 'sans'` locales, i.e. `en`,
         | and Lahzeh's FaNum cut draws ASCII 0-9 as Persian numerals — on an
         | English page that is simply wrong. Keeping it off `sans` is what
         | lets config/locales.php keep its promise that moving `en` back into
         | `supported` needs no other code change.
         */
        sans: ['Poppins', 'ui-sans-serif', 'system-ui', 'sans-serif'],
        arabic: ['Lahzeh', 'Peyda', 'Vazirmatn', 'Tahoma', 'sans-serif'],

        /*
         | Eyebrows and display accents. The frames set these in "Maneli",
         | now licensed and self-hosted (public/fonts/maneli/) with full
         | Latin + fa/ar coverage on its own. Idealist (Latin-only) and Doran
         | FaNum (fa/ar) remain as the fallback chain for any glyph Maneli is
         | missing. Always reach for this token rather than naming a face
         | directly — a bare `Idealist, serif` drops fa/ar onto a generic
         | serif.
         */
        display: ['Lahzeh', 'Maneli', 'Idealist', 'Doran FaNum', 'Vazirmatn', 'serif'],

        /*
         | Explicit digit runs. Rarely needed now that the three stacks above
         | lead with Lahzeh — every figure on the site already renders in it.
         | Reach for this token (or <SmartText>, which applies it) only where
         | a numeric run needs to be marked up in its own element anyway: the
         | `<bdi>` isolation that keeps a trailing number from reordering
         | around punctuation in RTL is the real reason to, not the face.
         |
         | Identical stack to `arabic`, so a numeric run inside Persian copy
         | keeps the same fallback behaviour as the copy around it.
         */
        numeric: ['Lahzeh', 'Peyda', 'Vazirmatn', 'Tahoma', 'sans-serif'],
      },

      /*
       | Digit tracking (user, 2026-09-11). Now a no-op, deliberately, and kept
       | in step with `.latin-nums` (app.css) — which also stopped tracking.
       |
       | Negative tracking was only ever compensating for `lining-nums`, which
       | in the Lahzeh FaNum cut selects full-em (1.0em/digit) Latin lining
       | forms. Removing that feature request returns the face to its designed
       | 0.36em advance, which reads correctly on its own; app.css carries the
       | measurements. Tracking on top of that only crowds the digits.
       |
       | It survives as a token rather than being deleted because
       | `TYPEFACE_CLASS.numeric` in resources/js/lib/typeface.ts emits
       | `tracking-numeric` on every <SmartText> digit run — this is the one
       | knob for that path, and a future design change may want it non-zero.
       |
       | If it is ever set negative again, note the scope limit measured
       | 2026-09-10: it reaches Latin-codepoint digits only. Chromium
       | suppresses letter-spacing inside runs the shaper treats as Arabic
       | script, so genuine Persian figures U+06F0-06F9 do not move at all.
       | `getComputedStyle` reports the value either way, so it resolving is
       | NOT evidence that it landed — measure the advance.
       */
      letterSpacing: {
        numeric: '0em',
      },

      fontSize: {
        /*
         | Figma "FA-Desktop/*" type scale. The variables report
         | `lineHeight: 100`; the laid-out nodes are what count, and they were
         | mis-measured when this file was first written. Every TEXT node on
         | the canonical Home frame (268:2962, 162 nodes) was re-measured on
         | 2026-08-21 and the scale is built on **1.25**, not 1.5:
         |
         |   12/15  14/17-18  16/20  18/22  20/25  22/28  24/30  28/35  32/40
         |   = 1.25 across the board; 36/46, 40/51, 48/61 and 64/81 = 1.27.
         |
         | Only 17 of the 162 nodes (10%) sit at 1.5, all of them 14px or 16px
         | running copy — so 1.5 survives as the deliberate looser leading for
         | long-form body text (`.rich-prose`), not as the scale default.
         | Cross-checked on 336:5623 (about) and 279:5924 (privacy).
         */
        'label-md': ['12px', { lineHeight: '1.25', fontWeight: '500' }],
        'label-lg': ['14px', { lineHeight: '1.25', fontWeight: '500' }],
        'body-md': ['14px', { lineHeight: '1.25', fontWeight: '400' }],
        'body-lg': ['16px', { lineHeight: '1.25', fontWeight: '400' }],
        'title-sm': ['18px', { lineHeight: '1.22', fontWeight: '400' }],
        'title-md': ['20px', { lineHeight: '1.25', fontWeight: '500' }],
        'title-lg': ['22px', { lineHeight: '1.27', fontWeight: '500' }],
        'heading-sm': ['24px', { lineHeight: '1.25', fontWeight: '500' }],
        'heading-md': ['28px', { lineHeight: '1.25', fontWeight: '500' }],
        // Standalone headings, set at leading-normal rather than 1.5:
        // `lg` is the legal-page h2 (279:6728), `xl` the 404 title (266:2831).
        'heading-lg': ['30px', { lineHeight: '1.27', fontWeight: '500' }],
        'heading-xl': ['32px', { lineHeight: '1.25', fontWeight: '500' }],
        'display-sm': ['36px', { lineHeight: '1.27', fontWeight: '700' }],
        'display-md': ['40px', { lineHeight: '1.27', fontWeight: '700' }],
        'display-lg': ['48px', { lineHeight: '1.27', fontWeight: '700' }],
        // Service block numerals (315:4854). The frame sets these in Maneli,
        // which now leads the `display` stack (see G8 in .figma-sync/GAPS.md).
        'display-xl': ['64px', { lineHeight: '1', fontWeight: '400' }],

        /*
         | Page headlines are a separate style from the scale above: SemiBold,
         | and set at leading-normal rather than 1.5. Measured off the frames —
         | a 48px line box is 61px tall (268:2999) and a 64px one is 81px
         | (268:3000), i.e. 1.27 in both cases.
         |
         | The file only ships 1440px frames, so the desktop value is pinned as
         | the clamp maximum and the viewport term takes over below it. At
         | 1440px `5vw` = 72px and `6.5vw` = 94px, so both clamp to the exact
         | Figma size; they only shrink on narrower screens.
         */
        'hero-line': ['clamp(28px, 5vw, 48px)', { lineHeight: '1.27', fontWeight: '600' }],
        'hero-accent': ['clamp(36px, 6.5vw, 64px)', { lineHeight: '1.27', fontWeight: '600' }],

        /*
         | Section headline, the tier below `hero-line`: SemiBold 40px on the
         | same 1.27 leading (a 40px line box measures 51px on 336:5623's
         | "ما چطور فکر میکنیم", "تیم سیزده" and "سیزده از کجا شروع شد", and on
         | the About CTA card 577:11230). `display-md` is the same size but a
         | different style — Bold on 1.5 — so it cannot stand in.
         */
        'section-line': ['clamp(28px, 3.4vw, 40px)', { lineHeight: '1.27', fontWeight: '600' }],
      },

      maxWidth: {
        // Figma content track: 1248 inside a 1440 frame (96 gutters).
        container: '1248px',
        frame: '1440px',
        // Centred copy blocks on Home / blog hero measure 612.
        measure: '612px',
      },

      boxShadow: {
        card: '4px 4px 12px 0px rgba(0, 0, 0, 0.05)',
        // Footer 279:6327 lifts off the page with an upward-cast shadow.
        footer: '0px -5px 10px 0px rgba(0, 0, 0, 0.05)',
      },

      backdropBlur: {
        header: '15px',
      },

      transitionTimingFunction: {
        brand: 'cubic-bezier(0.22, 1, 0.36, 1)',
      },

      zIndex: {
        header: '50',
        overlay: '60',
        menu: '70',
      },

      keyframes: {
        'fade-up': {
          '0%': { opacity: '0', transform: 'translateY(24px)' },
          '100%': { opacity: '1', transform: 'translateY(0)' },
        },
        marquee: {
          '0%': { transform: 'translateX(0)' },
          '100%': { transform: 'translateX(-50%)' },
        },
      },

      animation: {
        'fade-up': 'fade-up 0.6s cubic-bezier(0.22, 1, 0.36, 1) both',
        marquee: 'marquee 40s linear infinite',
      },
    },
  },

  plugins: [forms, typography, logical],
}
