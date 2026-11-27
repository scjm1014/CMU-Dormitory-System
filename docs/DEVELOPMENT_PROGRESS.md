# CMU Dormitory Management System development progress

The authoritative proposal is the 66-page July 2026 PDF supplied from Downloads. Page references below use the PDF viewer’s page numbers.

| Sprint | Scope | Status |
| --- | --- | --- |
| 1 | Laragon, MySQL development schema, account management, and authentication | Accounts tested. Dedicated MySQL schema migrated and seeded. |
| 2 | Online applications and the five-criterion questionnaire | Provisional form, versioned builder, and review workflow tested. |
| 3 | Dormitories, rooms, beds, and occupancy | Inventory, current occupancy, manual assignment, and history tested. |
| 4 | Personalized-SRTI recommendations and manager assignment review | Rankings, stable solver, manager review, and optional diversity comparisons tested. |
| 5 | Billing, QR and cashier payment records, verification, and notifications | Payment recording, verification, reminders, and announcements implemented. |
| 6 | Maintenance, complaints, exports, and system integration | Resident concerns, live dashboard totals, and PDF and Excel exports implemented. |

## Requirements and decisions

- Pages 5–7 define seven modules, six residence halls, and the applicant, resident, and manager roles. Page 44 makes resident-assistant accounts conditional on CMU approving their responsibilities.
- Pages 44–45 define current-status monitoring as fresh committed data at page load or refresh, and matching as personalized ranking with ties, incomplete lists, stable candidate pairs, and explicit unresolved cases.
- Pages 47 and 57 place matching in Laravel service classes. Page 58 separately mentions an HTTP microservice. The team confirmed the Laravel service architecture and the three account roles. Resident assistants will participate in usability testing.
- Pages 39–40 and 56 specify Bootstrap 5 and Blade. Use the CMU colors from the development brief.
- Page 41 describes internal QR references and manual verification. Actual transfer instructions require authorized CMU payment details. The application will record and verify payments.
- Pages 59 and 62 differ on respondent sampling. Confirm the approved method before UAT. Record SUS results only after participants complete testing.

## Inputs and verification

- Local PHP 8.3.33, Composer 2.10.2, Node.js 24.15.0, and npm 11.12.1 were verified. Laravel was updated from 13.30.1 to 13.44.1 within the existing Composer constraint to resolve lockfile advisories. Composer reported no remaining advisories after the update.
- Laragon MySQL 8.4.3 on port 3306 was verified with the dedicated `cmu_dormitory_dev` schema. All nine migrations ran there. The private `.env` remains Git-ignored. The provisional form and six dormitory names were seeded.
- The PHPUnit suite passed 33 tests and 220 assertions. The frontend build and Pint passed.
- A transactional MySQL smoke test passed 25 assertions across submission, approval, matching, assignment, cashier verification, maintenance, and PDF reporting. Fictional test records were rolled back. A sample PDF was rendered and visually checked.
- Browser smoke checks verified the public landing and account navigation at desktop and mobile widths.
- The team approved an editable provisional form and provisional eligibility workflow until CMU supplies its official documents. Published form definitions are immutable snapshots. Editing the draft changes later versions only. Each dormitory has editable internal placement guidance for managers.

## Personalized-SRTI and background review

The service implements the personalized preference ordering and weak stability rules in Sections 2 and 3 of [Fidan and Erdem (2021)](https://doi.org/10.1017/S1471068421000302). The questionnaire uses the five published criteria. Its ordered response codes follow the choice order in the questionnaire. Absolute code differences are available for comparison and explanations. Personalized-SRTI ranks by exact agreements within an applicant’s priority groups, moving to the next group only after full agreement in the current group. The number of agreements along that prefix gives equivalent ordering because the group sizes are fixed for each applicant. Candidates tied at the first incomplete group keep the same rank. CMU does not solicit named roommate preferences in the approved five-criterion questionnaire.

The smoking check is directional. If either student objects to a roommate who smokes and the other student smokes, the pair is excluded. Matching smoking habits count as agreement when neither applicant objects. The stable search considers mutually acceptable pairs and permits single applicants. A pair blocks only when both applicants are single or strictly prefer each other to their current match, evaluated separately for each person. The local solver checks at most 50,000 nodes, with a two-second deadline and a cohort limit of 150. An exhausted search has a distinct status. Managers review results and finalize assignments through the separate capacity-checked workflow.

Optional background comparison only uses voluntarily shared profile values and runs after the matching result. It is disabled by default pending institutional approval. Enable `DORMITORY_DIVERSITY_ENABLED=true` locally to exercise the workflow with fictional records. Withdrawing consent clears the values from subsequent manager views, including historical runs. A room group preview compares each pair and respects open beds.

Approval queues a recommendation run when a manager selects a hall or the provisional form contains an active hall preference. The job requires two available beds in the same room and at least two approved applicants with complete questionnaires. Managers can start runs on demand. A recommendation review creates no room or bed assignment.

## Local development

- Run `npm ci` and `npm run build` from the project root.
- Configure an authorized, project-specific MySQL database in the ignored `.env` before running `php artisan migrate`. Confirm the target is `cmu_dormitory_dev`. Use `php artisan db:seed --class=ProvisionalApplicationFormSeeder` and `php artisan db:seed --class=CmuDormitorySeeder` to initialize the provisional form and six hall records.
- Use `php artisan dormitory:create-manager` to create a manager through a masked password prompt. The hall seed contains names only. Configure rooms and beds from verified inventory or fictional demonstration data.
- Use Laragon’s PHP and serve Laravel from `public/`. From Laragon Terminal, `php artisan serve --host=127.0.0.1 --port=8000` serves the development application.
- Enable Laragon’s PHP ZIP extension for Composer archive installation and Excel downloads. For a one-off test command, use `php -d extension=zip vendor/bin/phpunit --do-not-cache-result`.
- Run `php artisan queue:work` during local testing of approval-triggered matching or configured email. In-app notices appear immediately. Set `DORMITORY_EMAIL_NOTIFICATIONS_ENABLED=true` only with valid, local mail settings.
- Managers must configure authorized QR images and payment instructions. The generated billing QR contains a local bill identifier. The initial workflow accepts one full settlement per bill and records unsuccessful attempts in history.
- Replace the labeled ImageGen placeholder assets under `public/images` with verified photographs when available.

### Placeholder image references

- `public/images/housing-exterior-placeholder.png` was generated with built-in ImageGen. Prompt “Photorealistic-natural website placeholder for a generic Philippine university housing portal. Wide 3:2 editorial photograph of a modest contemporary student residence exterior in a shaded tropical academic setting, leafy trees, warm late afternoon light, inviting but understated. The building is entirely fictional and unidentifiable, no university insignia, names, lettering, no people, no text. Architectural detail remains legible at a square crop. Useful as an explicitly labeled illustrative placeholder for later replacement.”
- `public/images/housing-room-placeholder.png` was generated with built-in ImageGen. Prompt “Photorealistic-natural generic shared student residence room for a university housing website placeholder, horizontal editorial composition with two simple single beds and compact desks, warm natural window light, practical student furnishings, neutral colors with subdued green accents, clean and realistic. Fictional interior, no people, logos, labels, university names or identifiable location.”

## User acceptance testing

1. Use fictional records and separate applicant, resident, and manager accounts. Have applicants register, submit the current form and questionnaire, and track a decision.
2. Have managers preview and publish a revised form, verify that a previous submission still displays its original questions, review a stable pair, compare a room group, and finalize a bed assignment.
3. Have residents check assignments and notices, submit a payment reference, and file a concern. Have managers verify the payment, resolve the concern, and check occupancy and report downloads.
4. Invite the approved management staff, resident assistant, and student participant groups after confirming the sampling method with the adviser. Administer the ten-item SUS from the proposal after tasks. For each respondent, sum the odd-item score minus one and five minus the even-item score, then multiply the sum by 2.5. Record actual results by group and overall.

