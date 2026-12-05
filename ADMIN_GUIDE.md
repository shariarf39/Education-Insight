# Admin User Guide — Education Insight 24/7

Admin panel: `https://your-site/ei-panel` (your administrator may have changed this address).
Log in with your email and password. If two-factor authentication (2FA) is on, enter the 6-digit code from your authenticator app.

**Language:** the admin panel opens in Bangla. Use the **বাং | EN** switch in the top bar (or the avatar menu) to change language. Your choice is remembered for the session.

**Dashboard at a glance**
- A greeting with today's English, Bangla (বঙ্গাব্দ) and Hijri dates.
- One-click shortcuts: write news, breaking ticker, notice, result, job circular, homepage builder, comments, ads.
- Today's numbers, the traffic chart and views by section.
- Top articles and stories waiting for review.
- Upcoming deadlines, recent activity, and system status. System status shows whether the cron scheduler is running, the queue backlog and the last backup.

**Notifications (bell icon):** editors are notified when a reporter submits a story for review. Reporters are notified when their story is approved, sent back or published. Click **Open post** to jump straight to it.

---

## 1. Publishing a news story

1. Click **+ Write news** in the top bar, or go to **News → All news → Write news**.
2. **বাংলা tab**
   - *Shoulder*: the small red line above the headline (optional).
   - *Headline*: required. The URL slug fills in automatically. Turn on **English (transliterated) slug** for a Latin URL.
   - *Summary*: shown on cards and in Google results.
   - *Body*: use the toolbar for headings, lists, tables, quotes, images, links and **Media** embeds. To embed YouTube, Facebook or X content, paste the post URL into the media dialog.
3. **English tab** (optional): fill in an English headline and body to publish the story on the English site (`/en/...`) as well.
4. **Media tab**
   - Upload the featured image. Use the crop tool to adjust it.
   - Write **alt text**. It is required for accessibility.
   - Add a caption and photo credit.
   - *Featured video*: paste a YouTube URL to show a video instead of the image.
   - *Attachments*: upload PDFs (notices, circulars, results). Readers can download them from the article.
5. **SEO tab**: leave it blank and the headline and summary are used automatically.
6. Right-hand panel
   - **Primary category** (required). It decides the URL and the label on the story.
   - Add more categories, tags (create new ones on the fly) and reporters (bylines).
   - **Flags**:
     - *Breaking*: adds the story to the red ticker for 24 hours.
     - *Lead*: the big story on the homepage.
     - *Featured*: the four stories next to the lead.
     - *Trending*, *Live blog*, *Hide from homepage*, *Allow comments* and *Sponsored* do what their names say.
7. Click **Create**.

### Formatting a story professionally

The editor shows the story with the website's fonts, so it looks exactly as readers will see it.

**Basic formatting tools**
- **Blocks:** Paragraph / H2 / H3 / H4. Use H2 for section titles inside the story; it gets a gold bar on the site.
- **Text colour / highlight:** use the brand palette (navy, green, gold, red, blue). These colours stay readable in dark mode too.
- **Font size and line height** for occasional emphasis. Keep the body at its default size.
- **Images:** Insert image ▸ tick **Show caption** to add a caption under the photo. You can place images full-width, left or right.
- **Tables:** use the first row as the header (it turns navy). Choose **Striped** for long tables.
- **Quick toolbar:** select any text to get bold, colours, link, H2/H3 and quote buttons.
- **Word count:** shown at the bottom of the editor.

**Styles menu: ready-made blocks**
| Style | Use it for |
|---|---|
| লিড অনুচ্ছেদ (Lead paragraph) | The first paragraph: larger, navy |
| তথ্য বক্স — নীল | "Know this" information |
| সফল/গুরুত্বপূর্ণ বক্স — সবুজ | Good news, key facts |
| সতর্কতা বক্স — সোনালি | Warnings, deadlines |
| জরুরি বক্স — লাল | Urgent alerts |
| বড় উদ্ধৃতি (Pull quote) | A strong quote, centred with gold lines |
| মূল পয়েন্ট তালিকা | A checklist with ✔ marks (select a bullet list first) |
| হাইলাইট | A yellow marker on a phrase |

**Story details (right-hand panel and Bangla tab)**
- **এক নজরে (key points):** up to 6 short points, shown in a green box at the top of the story.
- **Related stories:** pick up to 4 stories to show first under "আরও পড়ুন".
- **সূত্র ও সংশোধনী:**
  - Source name and link: shown after the story.
  - Correction note: if you fix a published story, explain the change here. It is shown publicly with the date.

Pasting from Word or other websites is cleaned automatically: unsafe code, odd fonts and foreign styles are removed.

### Workflow and statuses

| Status | Who | Meaning |
|---|---|---|
| Draft | everyone | Work in progress, not public |
| Pending Review | Reporter → **Submit for review** | Waiting for an editor |
| Approved | Editor / Sub-editor → **Approve** | Checked, ready to publish |
| Scheduled | Editor → **Publish** with a date | Goes live automatically at that time |
| Published | Editor → **Publish** | Live on the site |
| Archived | Editor | Removed from listings, kept in the database |

- **Send back** returns a story to the reporter with notes, shown in *Editor notes*.
- Reporters and contributors can edit only their own stories, and only while they are Draft or Pending.
- **Preview** opens the story as readers will see it, even before publishing.
- **Autosave**: while you edit, a draft revision is stored every 30 seconds. Click **Save** to apply your changes.
- **Revision history** (below the form): click *Compare* to see changes highlighted, or *Restore* to go back to an earlier version.
- **Editing lock**: if a colleague has the story open, you'll see "X is editing this post". Coordinate with them before saving.
- **Duplicate** copies a story as a new draft.
- Changing the slug or category of a published story creates a 301 redirect from the old URL automatically.

### Live blog (result day, exam day)

Turn on the **Live blog** flag and save. A **Live blog updates** table appears under the form. Click **Add update** for each new entry, and pin important ones. Readers' pages refresh every 30 seconds.

### Importing posts from the Facebook page

**News → Import from Facebook** brings in new posts from the newsroom's own Facebook page through the official Graph API.

- The first line of the Facebook text becomes the headline. If that line is long, its first sentence is used.
- The rest of the text becomes the story body, with links made clickable.
- The post photo becomes the featured image.
- The Facebook link is saved as the story's source.
- Posts without text are skipped, and a post is never imported twice.
- Imported posts are saved as **drafts** by default. Check the headline, category and image, then publish.

**One-time setup:** the page admin follows the steps in **Settings → Facebook**. They create a Meta app, generate a page access token, and put `FACEBOOK_PAGE_ID` and `FACEBOOK_PAGE_TOKEN` in `.env`, then run `php artisan config:cache`.

**Settings → Facebook** also sets:
- the default category and author for imported posts;
- whether imported posts are saved as drafts or published immediately;
- automatic hourly import, which needs the scheduler (cron) running on the server.

From the command line: `php artisan portal:import-facebook --limit=50` (add `--publish` to publish immediately).

## 2. Editing the homepage

Go to **Homepage & Menus → Homepage builder**.

- **Drag rows** to reorder sections. Changes appear on the site immediately.
- **New section**: pick a type (Lead block, Latest + Most read, Category block, Exam & Result Corner, Jobs, Notice board, Routines, Videos, Photo gallery, Opinion, Poll + Calendar, Newsletter, Ad slot).
  - For a *Category block*, choose the category, the number of stories and a layout: Grid, List, 1 big + list, or Carousel.
  - *Show an ad after this section* inserts an ad slot below the section.
- Turn a section off with the **Active** switch instead of deleting it.

**Breaking ticker**: go to **Homepage & Menus → Breaking ticker**. Add text, an optional link to a story or URL, and an expiry time.

**Menus**: go to **Homepage & Menus → Menu builder → Main menu → Manage items**.
- Add categories, pages or custom links. Choose a *Parent item* to create drop-downs.
- Turn on **Mega menu** for a category to show its sub-categories and latest stories.
- Drag items to reorder them.

## 3. Managing ads

1. **Monetisation → Ad positions** lists the slots on the site: header leaderboard, mobile header, sidebar, in-article, between sections and sticky mobile.
2. **Monetisation → Ad manager → New ad**
   - Choose the **position**.
   - **Type**: *Image banner* (upload an image and set a click URL) or *AdSense / HTML code* (paste the ad code).
   - **Device**: all, desktop only or mobile only.
   - **Start and end dates**: the ad stops automatically after the end date.
   - **Priority**: when several ads share a position, they rotate.
3. The table shows **impressions** (counted only when the ad is actually visible), **clicks** and **CTR**.
4. Set your AdSense publisher ID once in **Settings → Integrations**.
5. The in-article ad appears after paragraph N. Change N in **Settings → Content**.

## 4. Education modules

- **Notices**: official notices (ministry, boards, UGC, DSHE…) with PDF. They appear on the Notice board.
- **Results**: exam, year, pass rate, GPA-5 count and official link. They appear in the Exam & Result Corner. Edit the official result-site buttons in **Settings → Content**.
- **Job circulars**: organisation, vacancies, deadline (with a countdown badge on the site), apply link and PDF.
- **Routines**: upload class and exam routine PDFs.
- **Education calendar**: exam, admission, result and holiday dates.

## 5. Other daily tasks

- **Comments** (News → Comments): approve or mark spam one by one or in bulk, and **Block IP** for abusers. Set blocked words and auto-approval in Settings → Comments.
- **Polls**: create a question with 2–8 options and an optional end date. View the results bar chart.
- **Photo galleries / Videos / E-paper** (Media group): upload photos, paste YouTube links, or upload daily e-paper page images and a PDF.
- **Media library**: every uploaded file. Search, filter by usage or *missing alt text*, edit alt text, and copy WebP URLs.
- **Newsletter**: export subscribers to CSV, or **Send digest now**. The digest is queued and includes the top stories.
- **Push notifications**: pick a story, write the message and click **Send**. OneSignal must be configured.
- **Pages (CMS)**: About, Policies, Contact (with form), Advertise (rate card from Settings) and Team.

## 6. Administration

- **Users & reporters**: create staff accounts, assign roles, and fill in the reporter profile (photo, designation, bio, social links). That profile builds the byline and the `/reporter/...` page.
- **Roles & permissions**: tick boxes in the permission matrix to customise what each role can do.
- **Settings**: site name, logos, colours, contact details, social links, analytics IDs, comments mode, pagination style and **maintenance mode**. Use **Clear cache** if something looks out of date.
- **SEO tools**: default meta tags, robots.txt, and links to the sitemaps and RSS.
- **Redirects (301)**: add manual redirects for old URLs.
- **Reports & analytics**: views per story, category and reporter for any date range. Export to CSV.
- **Activity log / Login history**: see who changed what, and every login.
- **Backups**: run a database or full backup, then download or delete backup files. A backup also runs every night.
- **My 2FA security**: every editor and admin should turn this on.
