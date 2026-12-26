# YummyGo Design System v2.0
**College Canteen Ordering Platform**
*Vibrant, Social, Mobile-First*

---

## 🎨 Visual Identity

### Primary Palette
```
Primary Orange:     #FF5722 (Warm, energetic, food-centric)
Secondary Green:    #4CAF50 (Ready/Success state, healthy)
Accent Red:         #E53935 (Urgency, limited quantity)
Neutral Dark:       #1A1A1A (Text, dark mode base)
Neutral Light:      #FFFFFF (Background, light mode)
```

### Extended Palette
```
Orange Light:       #FFB74D (Hover, disabled states)
Orange Dark:        #E64A19 (Active, pressed states)
Green Dark:         #388E3C (Emphasis, active)
Gray Primary:       #424242 (Primary text)
Gray Secondary:     #757575 (Secondary text)
Gray Tertiary:      #BDBDBD (Borders, hints)
Gray Light:         #F5F5F5 (Backgrounds, subtle)
Blue Info:          #1976D2 (Info messages)
Yellow Warning:     #F57C00 (Warnings, attention)
```

### Dark Mode Overrides
```
Dark BG Primary:    #121212 (Main background)
Dark BG Secondary:  #1E1E1E (Cards, panels)
Dark Text Primary:  #FFFFFF (Primary text)
Dark Text Secondary:#BDBDBD (Secondary text)
```

---

## 📐 Spacing & Layout System

### Base Unit: 8px
```
Spacing Scale:
xs: 4px (micro spacing, borders)
sm: 8px (element padding, icon gaps)
md: 16px (section padding, component gaps)
lg: 24px (container padding, major sections)
xl: 32px (page margins, hero spacing)
xxl: 48px (large section breaks)
```

### Mobile Breakpoints
```
Mobile:    0–375px   (base, iPhone SE)
Tablet:    376–768px (iPad mini)
Desktop:   769px+    (laptops)

Viewport Padding:
Mobile:    16px horizontal
Tablet:    24px horizontal
Desktop:   32px horizontal
```

---

## 🔤 Typography System

### Font Stack
```
Headings:  'Poppins', sans-serif (700, 600 weights)
Body:      'Inter', sans-serif (400, 500 weights)
Mono:      'Courier New', monospace (for tokens, prices)
```

### Scale
```
Display:   48px (H1, hero title)
Heading 1: 36px (page titles)
Heading 2: 28px (section titles)
Heading 3: 22px (subsection titles)
Title:     18px (card titles, labels)
Body:      16px (standard text, readable)
Small:     14px (secondary info, captions)
Tiny:      12px (helpers, timestamps, badges)
```

### Line Height & Weight
```
Display:   1.1 × weight 700
Heading:   1.2 × weight 600
Body:      1.5 × weight 400
Small:     1.4 × weight 500
```

---

## 🎯 Component Palette

### Status Badges
```
Prepare:     Background: #FFF3E0, Text: #E65100, Icon: 🔥
InProgress:  Background: #E3F2FD, Text: #1565C0, Icon: ⏳
Ready:       Background: #E8F5E9, Text: #2E7D32, Icon: ✓
Collected:   Background: #F3E5F5, Text: #6A1B9A, Icon: 📦
Cancelled:   Background: #FFEBEE, Text: #C62828, Icon: ✗
```

### Button Styles
```
Primary (CTA):   #FF5722, white text, 48px min height, shadow
Secondary:       Border #FF5722, orange text, white bg
Ghost:           Transparent, text color, border on hover
Danger:          #E53935, white text, alert context
Success:         #4CAF50, white text, confirmation
```

### Food Card States
```
Available:       Full opacity, CTA visible, interactive
Limited:         Yellow border, "⚠️ Limited" badge
Sold Out:        Grayed, "SOLD OUT" overlay, disabled
Favorite:        ⭐ icon, highlight left border (#FFB74D)
```

### Order Status Timeline
```
Step 0 (Placed):      Gray circle, checked icon
Step 1 (Accepted):    Orange circle, checkmark
Step 2 (Preparing):   Orange circle, flame icon + pulse animation
Step 3 (Ready):       Green circle, gift icon + pulse animation
Step 4 (Collected):   Green circle, bag icon
```

---

## 🎬 Motion & Interactions

### Timing
```
Micro:       150ms (ripples, state changes)
Standard:    300ms (drawer open/close, modal)
Slow:        500ms (page transitions, hero reveals)
Easing:      cubic-bezier(0.4, 0, 0.2, 1) (Material standard)
```

### Feedback
```
Tap:         Ripple effect + 150ms scale (0.98 → 1)
Hover:       Brightness +5%, shadow elevation
Focus:       2px solid outline, 3px offset
Loading:     Skeleton pulse, 1.2s loop
Success:     Toast slide-in + auto-dismiss (3s)
Error:       Toast slide-in + color flash (red), 4s
```

### Reduced Motion
```
@media (prefers-reduced-motion: reduce) {
  * { animation-duration: 0.01ms !important; }
  Transitions: transform → opacity only
}
```

---

## 📱 Layout Patterns

### Dashboard (Mobile-First)
```
┌─────────────────────────────┐
│  Order Status Bar (Sticky)  │ ← Live status: Preparing → Ready
├─────────────────────────────┤
│  Food Schedule Widget       │ ← Time slots, pickup times
│  (Your Orders Today)        │
├─────────────────────────────┤
│  Browse Menu Grid           │ ← 1 col mobile, 3 col desktop
│  [Item] [Item] [Item]       │   (see separate design)
│  [Item] [Item] [Item]       │
├─────────────────────────────┤
│  Active Orders Section      │ ← In-progress orders
│  Track → Receipt → Reorder  │
├─────────────────────────────┤
│  🎯 Favorite Foods          │ ← Horizontal scroll
│  [⭐] [⭐] [⭐] [⭐]        │
└─────────────────────────────┘
↓ 80px Mobile Bottom Nav
```

### Order Status Bar (Sticky Header)
```
┌─────────────────────────────────────────┐
│ 🔔 Your Order: #T001                    │
│ Status: 🔥 Preparing — Est. 12 mins    │
│ Pickup: 9:30 AM                         │
└─────────────────────────────────────────┘
```

### Food Schedule Widget
```
┌─────────────────────────────┐
│ 🍽️ Your Food Schedule       │
├─────────────────────────────┤
│ Breakfast     9:00 - 9:30   │ (closed)
│ Mid-Morning   10:00 - 11:00 │ (open)
│ Lunch         12:00 - 1:30  │ (peak)
│ Snacks        3:00 - 5:00   │ (open)
└─────────────────────────────┘
```

---

## 🎨 Color Usage by Context

### Order Status (Primary UX)
```
Placed:      Gray (#757575)
Accepted:    Orange (#FF5722)
Preparing:   Orange + Pulse animation
Ready:       Green (#4CAF50) + Pulse animation
Collected:   Green (static)
Cancelled:   Red (#E53935)
```

### Food Availability
```
Available:       Vibrant, interactive
Limited:         Yellow border + warning badge
Sold Out:        Grayed (0.5 opacity), disabled click
Favorite:        Gold highlight left border
```

### Price & Value Display
```
Normal Price:    Gray (#424242)
Discounted:      Orange (#FF5722) + strikethrough
On Sale:         Green (#4CAF50) with "Save ₹X"
```

---

## ♿ Accessibility Standards

### Contrast Ratios (WCAG AA)
```
Primary text on white:    4.5:1 minimum
Secondary text:           4.5:1 minimum
Icons + backgrounds:      3:1 minimum
Focus indicators:         3:1 minimum
```

### Touch Targets
```
Minimum:    44×44px (mobile)
Comfortable: 48×48px (buttons, cards)
Spacing:    8px minimum between targets
```

### Keyboard Navigation
```
Tab order:   Logical, left-to-right, top-to-bottom
Focus:       Always visible, 2px outline, 3px offset
Links:       Underlined or icon+text
Forms:       Labels associated with inputs
```

---

## 📊 Data Visualization

### Food Charts (if needed)
```
Menu by Category:     Pie chart (vibrant segments)
Orders by Time:       Line/bar chart (orange accent)
Prep Time Estimates:  Timeline (visual queue)
Ratings & Reviews:    Star display (5-point system)
```

---

## 🚀 Anti-Patterns (DO NOT DO)

❌ Mixing flat + skeuomorphic design randomly
❌ Text smaller than 12px for body content
❌ Gray text on gray backgrounds
❌ Relying on color alone (always add icons/text)
❌ Removing focus indicators
❌ Animating width/height (use transform instead)
❌ Hardcoded pixel sizes (use spacing scale)
❌ Horizontal scroll on mobile
❌ Modal-heavy navigation
❌ Animations without reduced-motion respect

---

## 📦 Implementation Checklist

- [ ] Update CSS variables in `:root` and `[data-theme="dark"]`
- [ ] Implement spacing scale (xs, sm, md, lg, xl, xxl)
- [ ] Typography scale for all heading + body levels
- [ ] Status badge component library
- [ ] Food card component variants
- [ ] Order timeline component
- [ ] Dashboard layout restructure
- [ ] Mobile bottom nav (≤5 items)
- [ ] Dark mode contrast verification
- [ ] Reduced motion support
- [ ] Focus management in forms + modals
- [ ] Touch target audit (44px minimum)
- [ ] Test on 320px, 375px, 768px, 1024px

---

**Last Updated**: 2026-09-02
**Version**: 2.0 - UI/UX Redesign
**Status**: Ready for Implementation
