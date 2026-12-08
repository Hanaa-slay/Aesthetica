---
name: "Jardin d'Oranger"
description: "Système de design éditorial et botanique pour une boutique moderne de soins esthétiques visage et corps."
---

## Overview

**Jardin d'Oranger** incarne l'esthétique d'une maison française de soins botaniques méditerranéens : moderne, apaisée, lumineuse et rigoureuse. L'interface privilégie l'espace respirant, une hiérarchie typographique chaleureuse et une mise en valeur photographique nette des flacons et textures, sans surcharge promotionnelle.

Le style s'appuie sur un **minimalisme architectural doux** : surfaces tonales claires inspirées de la pierre calcaire (`#F9FAF6`), vert botanique profond (`#083726` / `#234E3C`) pour l'action principale, et argile ambrée (`#C88D5E` / `#845329`) pour les repères sensoriels et éditoriaux.

## Colors

La palette repose sur un vert sauge botanique profond (`primary`) associé à une terre d'ambre chaleureuse (`secondary` et `accent`) sur des fonds minéraux clairs. Les rôles `light:` et `dark:` garantissent un contraste WCAG AA minimum de 4.5:1 sur chaque paire surface/texte.

- **Primary :** Vert botanique profond pour les actions d'achat, la navigation active et les repères de confiance.
- **Secondary / Accent :** Argile ambrée et bronze chaud pour les notes olfactives, les évaluations et les badges éditoriaux.
- **Surfaces :** Dégradé tonal discret de blanc pur à pierre claire (`surface-container-low`, `surface-container`) pour structurer les fiches sans multiplier les bordures.

```yaml
colors:
  accent: "#C88D5E"
  on-accent: "#1A1C1A"
  success: "#235D43"
  on-success: "#FFFFFF"
  warning: "#9A5B13"
  on-warning: "#FFFFFF"
  light:
    primary: "#083726"
    on-primary: "#FFFFFF"
    primary-container: "#234E3C"
    on-primary-container: "#91BEA7"
    secondary: "#845329"
    on-secondary: "#FFFFFF"
    secondary-container: "#FDBC89"
    on-secondary-container: "#784920"
    tertiary: "#4D2323"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#673938"
    on-tertiary-container: "#E3A4A2"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#F9FAF6"
    on-background: "#1A1C1A"
    surface: "#F9FAF6"
    surface-dim: "#D9DAD7"
    surface-bright: "#F9FAF6"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F3F4F1"
    surface-container: "#EDEEEB"
    surface-container-high: "#E8E8E5"
    surface-container-highest: "#E2E3E0"
    on-surface: "#1A1C1A"
    surface-variant: "#DDE4DE"
    on-surface-variant: "#414944"
    outline: "#717973"
    outline-variant: "#C0C8C2"
    inverse-surface: "#2F312F"
    inverse-on-surface: "#F0F1EE"
    inverse-primary: "#A3D1B9"
  dark:
    primary: "#A3D1B9"
    on-primary: "#093827"
    primary-container: "#234E3C"
    on-primary-container: "#91BEA7"
    secondary: "#FAB986"
    on-secondary: "#4D2601"
    secondary-container: "#6B3E16"
    on-secondary-container: "#EAAB7A"
    tertiary: "#F7B6B4"
    on-tertiary: "#4D2424"
    tertiary-container: "#673938"
    on-tertiary-container: "#E3A4A2"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#111412"
    on-background: "#E2E3E0"
    surface: "#111412"
    surface-dim: "#111412"
    surface-bright: "#373A38"
    surface-container-lowest: "#0C0F0D"
    surface-container-low: "#1A1C1A"
    surface-container: "#1E201E"
    surface-container-high: "#282A29"
    surface-container-highest: "#333533"
    on-surface: "#E2E3E0"
    surface-variant: "#414944"
    on-surface-variant: "#C0C8C2"
    outline: "#8B938D"
    outline-variant: "#414944"
    inverse-surface: "#E2E3E0"
    inverse-on-surface: "#2F312F"
    inverse-primary: "#3C6753"
```

## Typography

L'identité typographique associe **Fraunces** pour les titres éditoriaux (chaleur humaniste et finesse des courbes), **Inter** pour les descriptions, formulaires et actions, et **IBM Plex Mono** pour les contenances (`30 ml`, `50 ml`), concentrations d'actifs et codes de commande.

```yaml
typography:
  display-lg:
    fontFamily: "Fraunces"
    fontSize: 48px
    fontWeight: 500
    lineHeight: 56px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Fraunces"
    fontSize: 32px
    fontWeight: 500
    lineHeight: 38px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Fraunces"
    fontSize: 36px
    fontWeight: 500
    lineHeight: 44px
    letterSpacing: -0.25px
  headline-lg-mobile:
    fontFamily: "Fraunces"
    fontSize: 28px
    fontWeight: 500
    lineHeight: 34px
    letterSpacing: -0.2px
  headline-md:
    fontFamily: "Fraunces"
    fontSize: 26px
    fontWeight: 500
    lineHeight: 32px
    letterSpacing: -0.15px
  headline-sm:
    fontFamily: "Fraunces"
    fontSize: 20px
    fontWeight: 500
    lineHeight: 28px
    letterSpacing: 0px
  title-lg:
    fontFamily: "Inter"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: -0.1px
  title-md:
    fontFamily: "Inter"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Inter"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Inter"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 18px
    letterSpacing: 0.1px
  label-lg:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Inter"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.2px
  label-sm:
    fontFamily: "Inter"
    fontSize: 11px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.3px
  mono-md:
    fontFamily: "IBM Plex Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0.2px
  mono-sm:
    fontFamily: "IBM Plex Mono"
    fontSize: 11px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.3px
```

## Layout & Spacing

La mise en page suit une **grille fluide à largeur maximale fixe (1280 px)** sur ordinateur avec des gouttières de `24px` et des marges latérales généreuses. L'échelle d'espacement repose sur un pas de `4px` / `8px`.

- **Desktop (1280px+) :** Grille 12 colonnes (`gap-lg`), en-tête épuré sur une ligne, rangée éditoriale à 2 colonnes suivie d'une grille produit à 4 colonnes sur le catalogue ; mise en page 2 colonnes équilibrée sur la fiche produit et le panier ; carte centrée sur la page d'authentification.
- **Mobile (< 768px) :** Passage en colonne unique (`grid-cols-1`), réduction des marges de page à `16px`.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 32px
```

## Elevation & Depth

La hiérarchie visuelle repose sur des **couches tonales plates** (`surface` -> `surface-container-low` -> `surface-container-lowest`) complétées par des bordures fines `1px` (`outline-variant`). Aucune ombre portée lourde n'est utilisée : seul un léger halo diffus est toléré au survol des cartes produits ou sur les menus contextuels.

## Shapes

Langage de formes **Soft Architectural** : les cartes produits, visuels et panneaux utilisent des angles doux (`rounded-lg`, `12px`), les champs de saisie adoptent un rayon modéré (`rounded-md`, `8px`), et tous les boutons d'action principaux ainsi que les filtres utilisent une forme pilule (`rounded-full`).

```yaml
rounded:
  sm: 4px
  DEFAULT: 8px
  md: 8px
  lg: 12px
  xl: 16px
  full: 9999px
```

## Motion & Micro-interaction

Les micro-interactions sont fluides, brèves et organiques. Les changements d'état des boutons et filtres réagissent en `150ms`, tandis que les transitions de surface et apparitions de tiroirs utilisent une courbe décélérée. Aucune animation décorative en boucle.

```yaml
motion:
  state-change:
    duration: 150ms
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

- **Ton :** Chaleureux, expert et apaisé — précis sur les actifs botaniques, jamais racoleur ni familier.
- **Casse :** Casse de phrase (*Sentence case*) pour tous les titres, boutons et étiquettes.
- **Libellés d'action :** Toujours formulés par le résultat concret (`Ajouter au panier`, `Passer la commande`, `Se connecter`, `Créer mon compte`).
- **Format numérique :** Prix en euros avec virgule et espace insécable (`48,00 €`), contenances en `ml` ou `g` (`30 ml`, `50 ml`), notes sur 5 (`4,9 / 5`).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Chip** → `@components/chip.html` — `chip-action`, `chip-input`, `chip-with-icon`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Stepper** → `@components/stepper.html` — `stepper-standard`, `stepper-invalid`
