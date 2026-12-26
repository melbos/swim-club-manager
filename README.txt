=== Swim Club Manager ===
Contributors:       mebo
Tags:               swimming, sports club, members, attendance, membership
Requires at least:  6.4
Tested up to:       7.2
Requires PHP:       8.1
Stable tag:         1.7.0
License:            GPL-2.0-or-later
License URI:        https://www.gnu.org/licenses/gpl-2.0.html

Run your swimming club from your website: members, attendance, fees and payment slips, schedules, results, equipment and parent accounts.

== Description ==

Lists in one spreadsheet, fees in another, attendance on paper and questions from parents on your phone. Swim Club Manager brings the everyday paperwork of a swimming club together on the website you already have.

It is made for small and medium clubs where the same few people coach, collect the fees and answer the parents. It is free, with no limit on the number of members, and your club's data stays on your own website.

= What saves you the most time =

* **Payment slips that send themselves.** At the start of the month every active member gets a Croatian payment slip (HUB 3A) by email. Parents scan the barcode with their banking app and pay. The club gets a short report, with the names of anyone who was missed.
* **Results without typing.** Upload the result file of a meet, as SPLASH Meet Manager (LENEX) or Hy-Tek Meet Manager (SDIF) exports it, and your swimmers' times are added after you check them. Croatian clubs can also fetch results from the database of the Croatian Swimming Federation, in one click or every day by themselves. Personal bests by year and by pool length are put together for you.
* **Parents find the answers themselves.** With their own account they see their child's fees with payment slips, the next training, attendance and competition entries, and answer "coming" or "not coming" to a competition.
* **How far to the norm.** Enter the season's qualifying times, or just the points of a points standard, and next to each personal best competitors and parents see how much is left. Times for points standards are worked out from the World Aquatics base times.
* **Attendance in a minute.** The dashboard lists today's trainings. Open one, mark who is present, absent or excused, and save.

= Everything in one place =

* **Members.** Contact details, parent or guardian, group, photo, fees, attendance, orders and results of each swimmer, on one screen with tabs. Staff notes stay with the staff.
* **Import.** Bring in the list you already have from Excel, or paste it from Word. You see what will be added before anything is saved, and members who are already in are skipped.
* **Fees.** See at a glance whose fee for the month is paid, pending or waived, with lower fees for a second and third child.
* **Groups and schedules.** Days, times, pool, coach and number of places. Change it once, and the website shows it straight away.
* **Competitions.** The season's calendar, entries, parents' consents and entry fees, with payment slips for the entry fee. You can also type in the times yourself, relays included.
* **Swimmer pages.** Every competitor can have a page on the website with personal bests, World Aquatics points, progress by season and recent competitions, if the family agrees.
* **Club equipment.** Show T-shirts, caps and goggles with prices and sizes. Parents order for their own child, and you follow every order until it is delivered.
* **Online registration.** Parents fill in a form on your website. You review it before the child becomes a member, and on approval the parent gets the membership application form as a PDF, with the enrolment fee slip.
* **Seasons.** Groups, fees, attendance and competitions are kept by season, and the new season starts by itself on 1 September.

= Everyone sees what they need =

* **The website's administrator** can do everything, and is the only one who can change the settings.
* **Club admins** look after members, groups, attendance, competitions, club equipment and orders.
* **Coaches** look after members, groups and attendance. On a member's record they can also enter fees, competition entries and equipment orders.
* **Parents** log in and see only their own children: fees and payment slips, attendance, orders, competition entries and results. They can correct contact details and the photo, and nothing else. They do not see staff notes.

Members and their data are not public. The training schedule can show the first name, last name and year of birth of the swimmers in each group, so that parents can find theirs. If a family does not want that, tick one box and the child is not shown on the website.

= Made in Croatia =

The plugin was made for clubs in Croatia and comes in English and Croatian. Please note before you install it:

* a valid Croatian personal identification number (OIB) is needed for each member you add by hand, unless you switch this off in Settings; members from an imported list or the website form can get it later
* age categories are those of the Croatian Swimming Federation
* prices are in euros

Is your club in another country and would you like to use it? Write in the [support forum](https://wordpress.org/support/plugin/swim-club-manager/) and say what you need.

= Show it on your website =

Put any of these on a page. The Dashboard has the same list, ready to copy.

* `[swimclma_groups_schedule]` — training groups and the weekly schedule
* `[swimclma_competition_calendar]` — competitions of the season
* `[swimclma_equipment_catalog]` — club equipment, with ordering for logged-in parents
* `[swimclma_registration]` — registration form for new members, in four steps
* `[swimclma_parent_account]` — the parent account: fees and payment slips, next training, attendance, results and norms, competition answers and consents
* `[swimclma_competitors]` — the club's competitors by group, each linking to their own page
* `[swimclma_swimmer_profile]` — one competitor's page with personal bests, points, norms and progress
* `[swimclma_contact_form]` — contact form that emails the club
* `[swimclma_event_form event="…" options="…|…"]` — entry form for a club event
* `[swimclma_groups_schedule layout="week"]` — the club's week, one column per day
* `[swimclma_competition_calendar layout="list" limit="5"]` — upcoming competitions as a list
* `[swimclma_member_results member_id="123"]` — personal bests of one swimmer
* `[swimclma_attendance_stats member_id="123"]` — attendance rate of one swimmer
* `[swimclma_member_list]` — list of members, visible only to logged-in staff

The schedule and the calendar show the active season. To show another one, add for example `season="2025-26"`.

== Installation ==

1. In WordPress, go to **Plugins → Add New Plugin**, search for "Swim Club Manager", then install and activate it.
2. Open **Swim Club → Settings** and enter the club's email address and the monthly fees.
3. Add your training groups under **Swim Club → Groups & Schedules**.
4. Add members, or put the registration form on a page and let parents fill it in.

== Frequently Asked Questions ==

= Is it free? =

Yes. There is no paid version and no limit on the number of members.

= Where is our data kept? =

In the database of your own website. Nothing is sent elsewhere, except when you choose to fetch a swimmer's results; see **External services**.

= How does a parent get access to their child's record? =

Create a WordPress user with the role **Parent** and the same email address as on the child's record. The two are then linked automatically. You can also choose the account yourself on the member's Club Details.

= Can one parent have several children in the club? =

Yes. All of them are linked to the same account, and you can set the lower fee for a second and third child.

= Can a child be left out of the public schedule? =

Yes. Tick "Do not show this member on the website" on the member's Club Details. A child registered online is shown only if the parent allowed it in the form.

= Does it take online payments? =

No. Parents pay to the club's bank account, with the payment slip or on their own, and you mark the fee as paid.

= How do the monthly payment slips work? =

Enter the club's name, address and IBAN in **Swim Club → Settings**, choose the months in which you charge a fee, and switch on sending. From the next month on, the plugin records the fee for every active member on the 1st and emails the slip as a PDF. Members who have already paid, or do not pay, are skipped. You can also open or send a single slip from the member's record.

The slip is made on your own website. Emails go out the way your website sends all its email, so first check that those arrive. WordPress does scheduled work when someone visits the site, so on a quiet website the slips can go out a little later.

= Where do the official results come from? =

From [croswimspace.org](https://croswimspace.org/), the public results database of the Croatian Swimming Federation. The plugin is not made or endorsed by the Federation. Results are fetched when staff press the button, or once a day if you switch that on in Settings → Results and Norms.

= What happens when a new season starts? =

On 1 September the plugin switches to the new season by itself. Records from earlier seasons stay. In Settings you can also choose to keep working in a particular season.

== Screenshots ==

1. The dashboard with today's trainings
2. All members, with their group, status and this month's fee
3. Adding a member
4. Taking attendance
5. Groups with schedule, pool, coach and free places
6. Adding a group
7. The season's competitions
8. Adding a competition
9. Membership fees of one member, with payment slips
10. A payment slip with a barcode for banking apps
11. Personal bests by year and pool length
12. Club equipment
13. Adding equipment
14. Equipment orders
15. Settings
16. What a parent sees: the record of their own child
17. On the website: the training schedule
18. On the website: a swimmer's attendance and results
19. On the website: club equipment
20. On the website: the registration form

== External services ==

The plugin can fetch a swimmer's results from [croswimspace.org](https://croswimspace.org/), the public results database of the Croatian Swimming Federation (Hrvatski plivački savez). This is optional and useful only to clubs in Croatia.

Nothing is sent until a staff member presses **Fetch results** or **Refresh results** on a member's Results tab, or switches on **Update competitors' results from croswimspace.org every day** in Settings → Results and Norms (off by default). With that on, the plugin checks up to 12 active competitors a day. For a competitor who is not linked yet, the first and last name are sent to find the swimmer, and the swimmer is linked only when exactly one result has the same name and year of birth. After that, only the swimmer's code in that database is sent. The request comes from your server, so the service also sees its IP address. The fetched results are stored on your site until you press **Remove fetched results** or delete the member.

The plugin can also fetch the federation's competition calendar from [croswim.org](https://www.croswim.org/), the federation's website. This happens only when a staff member presses **Fetch the calendar** or **Fetch again** in Competitions → Federation calendar. Only the year is sent, nothing about the club or its members. The links to the rules of a competition lead to PDF files on croswimspace.org.

The services publish no separate terms of use or privacy policy. Swimmers who do not want their results published there can write to the address given on its pages; contact details: [hrvatski-plivacki-savez.hr/kontakt](https://hrvatski-plivacki-savez.hr/kontakt).

== Changelog ==

= 1.7.0 =
* New: Competitions → Federation calendar (Croatian sites). Fetch the competitions of the Croatian Swimming Federation and add the ones your club enters with one click: name, dates, pool, type and age categories are filled in. The same competition can't be added twice
* Norms: a medley written without "m", such as "200 medley", is read too
* Norms: when the member's gender is missing, staff and the member's own parent see why there is no norm

= 1.6.0 =
* New: competitors' results can be updated from croswimspace.org every day by themselves (Settings → Results and Norms, off by default). A competitor not linked yet is linked when exactly one swimmer has the same name and year of birth
* New: `[swimclma_competitors]` and `[swimclma_swimmer_profile]` — a page for every competitor with personal bests, World Aquatics points, progress by season and recent competitions. Only swimmers whose family allows the public list are shown, with the year of birth and no photo
* New: norms. Enter qualifying times, or a points standard such as "all events; 420 points", and the time for every event is worked out from the World Aquatics base times. Next to each personal best it shows how much is left to the nearest norm
* New: members have a gender, used for the points and for norms
* New: the parent account shows results, personal bests and the norms, with a link to the public swimmer page
* New: on approval of a registration the parent gets the membership application form as a PDF, filled in with the child's data, and the enrolment fee slip. The declaration text is set in Settings
* New: enrolment fee with its own payment slip, sent to one member or to all; entry fee slips for competitions, sent to everyone entered with one click or opened by the parent
* Payment slips and the application form share one PDF writer

= 1.5.0 =
* New: `[swimclma_parent_account]` — parents see their child's fees with payment slips, the next training, attendance this season and by month, answer "coming" or "not coming" to competitions the coach proposed, and change consents and contact details. A parent with several children switches between them. Parents go to this page after signing in, without the admin bar
* New: `[swimclma_contact_form]` and `[swimclma_event_form]` — forms that email the club; nothing is stored on the site
* New: the registration form comes in four steps (member, parent, programme, consents) and asks whether the child can swim and which programme; without JavaScript it is one page as before
* New: `layout="week"` for `[swimclma_groups_schedule]` and `layout="list"` for `[swimclma_competition_calendar]`
* Members: "Not coming" is shown in a member's competitions when the parent declined
* New: Competitions → Import results reads a meet's result file in the international formats, LENEX (.lef, .lxf; SPLASH Meet Manager) and SDIF (.sd3, .cl2; Hy-Tek Meet Manager), finds your swimmers by name and year of birth, and adds their times to results and personal bests after you check them. Nothing is fetched from anywhere
* The croswimspace.org results box is shown on Croatian sites, and on members already linked to it
* New: `[swimclma_competition_calendar]` takes `filters="1"` and `ical="1"`; the calendar can be added to a phone or Google Calendar

= 1.4.1 =
* New: clubs outside Croatia can switch off the required OIB in Settings → Members; an OIB that is entered is still checked
* For developers: the `swimclma_require_oib` filter does the same in code

= 1.4.0 =
* New: import members from Excel (.xlsx) or CSV; columns are recognised by their headings, and nothing is saved before you check the preview
* New: paste a list from Word, with groups and years of birth, and the groups are added too
* Imported members can be saved without an OIB until you enter it

= 1.3.3 =
* Phones: attendance buttons are always in sight and big enough for a finger
* Phones: fees, orders, competition entries, groups and equipment are shown as cards with the name of each value; the members list shows group, status and this month's fee
* Phones: personal bests on the member's Results tab stay a table that scrolls sideways
* Phones: a shadow on the training schedule shows that there are more days to scroll to
* Fixed: recent sessions used the English letters P, A and E in every language
* Fixed: recent sessions showed the previous day on sites west of UTC
* Fixed: today's trainings on the dashboard ran off the screen on phones
* Fixed: the right edge of the competition calendar was cut off on phones

= 1.3.2 =
* Changed: staff notes on a member are no longer shown to the parent
* New: fetch a swimmer's official results from croswimspace.org, the results database of the Croatian Swimming Federation, on the member's Results tab
* New: individual medley disciplines (100, 200 and 400 m)
* Changed: club equipment is ordered with an account linked to a member, and the order is saved for that member. The public order form, which could be used for spam, is gone; other visitors get a link that opens their email program
* Fixed: training times overlapped in the weekly schedule of groups with two trainings a day; times are 24-hour, so the AM and PM marks are gone
* Fixed: names with č, ć, đ, š and ž are in the right alphabetical order on the website
* Competition calendar: dates stay on one line and age categories run from youngest to oldest
* New: payment slips (HUB 3A) with a barcode, as a PDF for each unpaid fee, and by email to all active members at the start of the month if you switch it on in Settings
* The club's name, address and IBAN can be entered in Settings
* Links to Settings are shown only to those who can open them
* Fixed: times on the member's Results tab in the admin no longer break in the middle
* Results tables keep the year in view and show when there is more to scroll to

= 1.3.1 =
* New: Croatian translation
* Fixed: names of disciplines and strokes can now be translated

= 1.3.0 =
* New: `[swimclma_registration]` shortcode — parents register online, and club staff review the registration before the member becomes active
* New: Active Season setting — automatic (switches every 1 September) or a fixed season of your choice
* New: seasons go back to 2001/02, and season lists show the newest first
* Fixed: seasons after 2025/26 are now created automatically, including the next one so you can prepare ahead
* Fixed: a membership fee is now filed under the season of its own month and year; existing records are corrected once on upgrade
* Fixed: attendance rates, the dashboard, and shortcodes were stuck on season 2025/26
* Fixed: competitions from 1 September 2026 that were filed under 2025/26 by default move to the correct season
* New: "Do not show this member on the website" option on the member's Club Details, which hides the member from the public group list, attendance, and results
* Security: member names could be read by anyone through the WordPress REST API; members are no longer available there
* Fixed: attendance shortcode showed 0% for a member that does not exist
* Fixed: using the same shortcode more than once on a page caused a fatal error
* Fixed: shortcode icons were missing for visitors who are not logged in
* Groups schedule shortcode: shows last season's groups until groups are assigned to the new season
* Training groups are no longer created on activation — each club adds its own; existing groups are kept
* The programme filter on the Groups page appears only if a group still has a programme; removed unused programme setup code and the non-working `program` attribute from the docs
* New groups are assigned to the active season by default

= 1.2.0 =
* Members list: removed the City column and adjusted the Name, Group, and Membership Fee column widths
* Club Equipment list: the Size, Condition, Purchased, and Notes columns now hide below a 1500px viewport width for a cleaner view on smaller admin screens
* Admin controllers refactored to share common save/delete logic via the base Controller class (internal, no behavior change)

= 1.1.0 =
* Members admin page reorganized into tabs: Personal Information, Club Details, Membership Fee Payments, Club Equipment Orders, Competition Entries, and Results
* Competition entries: added an Edit action on the entries table, a wider result-time field, and a per-entry pool length (25m/50m, auto-filled from the competition)
* Competition disciplines: added 4x50m and 4x100m Freestyle Relay; the existing 4x50m/4x100m (medley) Relay disciplines now record which leg (1st–4th) and stroke a member swam
* New: personal-bests results matrix per member — best time per pool length / year / discipline, with an all-time-best row and a relay results table. Available as the "Results" tab in admin and via the new `[swimclma_member_results]` shortcode on the frontend
* New: Shortcodes list on the Dashboard page for quick copy-paste reference
* Admin CSS and the Members admin template refactored into smaller per-component files for maintainability

= 1.0.0 =
* Initial release