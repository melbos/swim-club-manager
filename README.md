# 🏊 Swim Club Manager

**Run your swimming club.** Free, for WordPress. 🇭🇷 **[Opis na hrvatskom, sa slikama](README.hr.md)**

[![Version](https://img.shields.io/github/package-json/v/melbos/swim-club-manager?style=flat-square&label=version&color=2e7d32)](README.txt)
[![WordPress](https://img.shields.io/badge/WordPress-6.4%2B-75D368?style=flat-square)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-018EFB?style=flat-square)](https://php.net)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-135e96?style=flat-square)](LICENSE)
[![Try it live](https://img.shields.io/badge/Try%20it%20live-WordPress%20Playground-3858e9?style=flat-square)](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/melbos/swim-club-manager/main/blueprint.json)

**🚀 [Try the live demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/melbos/swim-club-manager/main/blueprint.json)** — runs entirely in your browser via [WordPress Playground](https://playground.wordpress.net/), no install required. Loads straight into the plugin's Dashboard as a logged-in admin.

## ✨ What it does

| | | |
|---|---|---|
| 💶 | **Payment slips** | A Croatian HUB 3A slip with a barcode, emailed to every active member at the start of the month |
| 🥇 | **Official results** | Fetched from the Croatian Swimming Federation's public database, with personal bests by year and pool length |
| 👪 | **Parent accounts** | Parents see their own child's fees, slips, attendance, entries and results |
| ✅ | **Attendance** | Today's trainings on the dashboard; mark who came and save |
| 👥 | **Members** | Contacts, group, photo, fees, orders and results on one screen |
| 📅 | **Groups & schedules** | Days, times, pool, coach and free places, shown on the website straight away |
| 🏆 | **Competitions** | Season calendar, entries, consents and entry fees; meets from the Croatian Swimming Federation's calendar added with one click |
| ⏱️ | **Norms** | How far each personal best is from the qualifying time |
| 🎽 | **Club equipment** | A catalogue with sizes and stock; parents order for their own child |
| 📝 | **Online registration** | Parents apply on the website, the club reviews |

[Plugin page on WordPress.org](https://wordpress.org/plugins/swim-club-manager/) · [Full description](README.txt)

## 🧩 Shortcodes

| Shortcode | Description |
|---|---|
| `[swimclma_groups_schedule group_id="123" season="2026-27"]` | Training groups & weekly schedule (both attributes optional) |
| `[swimclma_competition_calendar season="2026-27"]` | Upcoming competitions for a season |
| `[swimclma_equipment_catalog in_stock="1"]` | Club equipment catalog; logged-in parents order for their linked members, everyone else gets a link to ask by email |
| `[swimclma_member_list]` | Member list (visible to logged-in staff only) |
| `[swimclma_attendance_stats member_id="123"]` | One member's attendance rate |
| `[swimclma_member_results member_id="123"]` | One member's personal-best times, grouped by pool length, year and discipline |
| `[swimclma_competitors]` | Competitors whose family allows the public list, with links to their pages |
| `[swimclma_swimmer_profile]` | One competitor's page: personal bests, points, norms and progress |
| `[swimclma_registration]` | Membership registration form in four steps; new registrations appear in Members as Pending |
| `[swimclma_parent_account heading="h1"]` | Parent account: fees and payment slips, next training, attendance, competition answers, consents (`heading` optional) |
| `[swimclma_contact_form subject=""]` | Contact form that emails the club |
| `[swimclma_event_form event="" options="a\|b" label=""]` | Entry form for a club event, emailed to the club |
| `[swimclma_groups_schedule layout="week"]` | The club's week, one column per day |
| `[swimclma_competition_calendar layout="list" limit="5"]` | Competitions as a list with a date box |

## 📦 Installation

1. Upload the `swim-club-manager` folder to `/wp-content/plugins/`
2. Activate through the Plugins menu
3. Configure under **Swim Club → Settings**

## 🛠️ Developer Notes

How the code is organised, autoloading, and the Sass build: [`docs/DEVELOPMENT.md`](docs/DEVELOPMENT.md).

## 📄 License

[GPL-2.0-or-later](LICENSE)
