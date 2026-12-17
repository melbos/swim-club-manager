# 🏊 Swim Club Manager

**Member management, training attendance, groups & schedules, competition calendar, and club equipment catalog — all in one place.**

[![Version](https://img.shields.io/badge/version-1.4.0-2e7d32?style=flat-square)](README.txt)
[![WordPress](https://img.shields.io/badge/WordPress-6.4%2B-75D368?style=flat-square)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-018EFB?style=flat-square)](https://php.net)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-135e96?style=flat-square)](LICENSE)
[![Try it live](https://img.shields.io/badge/Try%20it%20live-WordPress%20Playground-3858e9?style=flat-square)](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/melbos/swim-club-manager/main/blueprint.json)

A WordPress plugin built for swimming clubs to run day-to-day operations — from a single admin dashboard.

**🚀 [Try the live demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/melbos/swim-club-manager/main/blueprint.json)** — runs entirely in your browser via [WordPress Playground](https://playground.wordpress.net/), no install required. Loads straight into the plugin's Dashboard as a logged-in admin.

---

## ✨ Features

| | Module | What it does |
|---|---|---|
| 👥 | **Members** | Full profiles — personal info, club details, membership fees, equipment orders, competition entries, and results — organized into tabs on a single edit screen |
| ✅ | **Attendance** | Per-session training log with present / absent / excused status, taken straight from today's schedule |
| 📅 | **Groups & Schedules** | Training groups with weekly schedule management, trainer and location per session |
| 🏆 | **Competition Calendar** | Upcoming meets with participant tracking |
| 🥇 | **Competition Entries & Results** | Log which disciplines a member is entered in per meet — including relay leg/stroke and pool length — with personal-best times automatically summarized in a year-by-year, pool-length results matrix |
| 🎽 | **Club Equipment Catalog** | Club gear catalog with per-size stock, condition, and pricing |
| 📦 | **Orders** | Track equipment orders per member, with status updates |
| ⚙️ | **Settings** | Club name, active season, and membership fee configuration |

All data lives in the WordPress admin. Six shortcodes expose the relevant pieces on the frontend — see **Shortcodes** below, or the copy-paste-ready list on the plugin's **Dashboard** page in wp-admin.

## 🖥️ The Dashboard

The **Swim Club → Dashboard** page is the plugin's home base:

* A hero banner with club name, active season, and a swimmer icon
* Live stat cards — total members, active members, training groups, today's sessions
* Today's sessions with a one-click **Take attendance** action
* Quick actions to add a member, record attendance, or create a group
* A "Getting Started" checklist that tracks setup progress
* The full shortcode reference for the frontend

## 🎨 Color Palette

The admin UI uses a consistent blue-to-green palette across the dashboard, stat cards, and status badges:

| Swatch | Role | Hex |
|---|---|---|
| ![#018EFB](https://img.shields.io/badge/-018EFB?style=flat-square&color=018EFB) | Hero gradient start | `#018EFB` |
| ![#75D368](https://img.shields.io/badge/-75D368?style=flat-square&color=75D368) | Hero gradient end | `#75D368` |
| ![#135e96](https://img.shields.io/badge/-135e96?style=flat-square&color=135e96) | Primary accent (links, stat numbers, active states) | `#135e96` |
| ![#2e7d32](https://img.shields.io/badge/-2e7d32?style=flat-square&color=2e7d32) | Success / active status | `#2e7d32` |
| ![#1d2327](https://img.shields.io/badge/-1d2327?style=flat-square&color=1d2327) | Primary text | `#1d2327` |
| ![#50575e](https://img.shields.io/badge/-50575e?style=flat-square&color=50575e) | Muted text | `#50575e` |
| ![#f6f7f7](https://img.shields.io/badge/-f6f7f7?style=flat-square&color=f6f7f7) | Panel background | `#f6f7f7` |

## 🧩 Shortcodes

| Shortcode | Description |
|---|---|
| `[swimclma_groups_schedule group_id="123" season="2025-26"]` | Training groups & weekly schedule (both attributes optional) |
| `[swimclma_competition_calendar season="2025-26"]` | Upcoming competitions for a season |
| `[swimclma_equipment_catalog in_stock="1"]` | Club equipment catalog; logged-in parents order for their linked members, everyone else gets a link to ask by email |
| `[swimclma_member_list]` | Member list (visible to logged-in staff only) |
| `[swimclma_attendance_stats member_id="123"]` | One member's attendance rate |
| `[swimclma_member_results member_id="123"]` | One member's personal-best times, grouped by pool length, year and discipline |
| `[swimclma_registration]` | Membership registration form; new registrations appear in Members as Pending |

## 📦 Installation

1. Upload the `swim-club-manager` folder to `/wp-content/plugins/`
2. Activate through the Plugins menu
3. Configure under **Swim Club → Settings**

## 🛠️ Developer Notes

Autoloading conventions, the admin controller architecture, and the Sass build for public-facing styles are documented in [`README.txt`](README.txt) under **Developer Notes**.

## 📄 License

[GPL-2.0-or-later](LICENSE)