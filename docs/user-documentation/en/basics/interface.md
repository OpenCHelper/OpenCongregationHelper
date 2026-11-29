---
type: documentation
icon: heroicon-o-computer-desktop
title: The interface
order: 2
---

Every page of the application shares the same layout.

![Overview of the interface](/docs/user-documentation/en/basics/assets/interface-overview.webp)

1. **Sidebar**: the menu, divided into groups. You only see the items your role allows you to use.
   - **Territory Department**: Territories, Zones, Campaigns and Assignments;
   - **Public Witnessing**: Posters and Storage;
   - **Publications**: Regular publications, Requests and Publication list;
   - **Administration**: Users, Roles, Departments, Tags and Settings;
   - **Developer**: the logs of the application, of the emails sent and of the changes made.

   A number next to an item points out something to check: next to **Campaigns** (amber) the campaigns ending within
   7 days, next to **Assignments** (red) the territories still out for a campaign that has ended, next to **Requests**
   (amber) the publication requests still to order or retrieve. The number next to **Tags** is simply how many tags
   there are.
2. **Help**: opens the page of this guide that explains the current screen, in a side panel.
3. **Global search**: searches territories, zones, campaigns and more at once (see below).
4. **Language**: switches the language of the interface (English, Italian or Spanish).
5. **Notifications**: the bell shows the number of unread notifications (see [Notifications](notifications)).
6. **User menu**: your [profile](profile), the look of the interface (see below), **Install app** (see
   [Installing the app](#installing-the-app)), **About** (the version of the application, plus those of Laravel,
   Filament and PHP outside of production, and the **Report a bug** button) and the **Sign out** button.
7. **Documentation**: opens this guide.
8. **Page actions**: the main buttons of the current page (e.g. **New territory**).

## Global search

Click the search field (or press <kbd>Ctrl</kbd>+<kbd>K</kbd>, <kbd>⌘</kbd>+<kbd>K</kbd> on Mac) and start typing. The
search looks into:

- **territories**: name, description, zone, notes and tags;
- **zones**, **campaigns**, **roles**, **publications** and **storage places**: name;
- **tags**: name, slug and type;
- **posters**: title and code.

You only find what your role allows you to see.

Click a result to open it.

![Global search results](/docs/user-documentation/en/basics/assets/global-search.webp)

## Changing language

Click the flag in the top bar and pick a language. The choice is remembered for your browser. The language of the
emails you receive is set in your [profile](profile) instead.

![Language selector](/docs/user-documentation/en/basics/assets/language-switch.webp)

## Customizing the look

Open the user menu (your initials in the top right corner) and click **Settings**: a panel opens where each user can
personalize the interface. The choices are saved in the browser:

- **Mode**: light, dark or follow the system;
- **Layout**: sidebar, compact sidebar, no top bar or top navigation bar;
- **Color**: the accent color;
- **Font**: font family and size, and the **density** of the interface.

![Settings panel](/docs/user-documentation/en/basics/assets/ui-switcher.webp)

## Help panel

On pages linked to this guide, the **Help** button opens the related documentation in a side panel, without leaving
the page. Click **Open documentation** to read it in full.

![Help panel](/docs/user-documentation/en/basics/assets/help-slideover.webp)

## Tables

Most pages show a table. All tables work the same way:

- click a **column header** to sort;
- use the **Search** field above the table, or the search fields under some headers, to filter the rows;
- the **filter** button (funnel icon) opens the available filters; the number on it tells how many are active;
- the **columns** button lets you show or hide optional columns;
- tick the **checkboxes** on the left to select rows and run **bulk actions** on them;
- the **Per page** selector at the bottom changes the number of rows shown.

## Unsaved changes

If you try to leave a page with unsaved changes, the application asks for confirmation.

## On smartphones

On small screens the sidebar is replaced by a **bottom navigation bar**. Tap **More** to reach the other menu items.
Forms and dialogs open as panels sliding from the side, which are easier to use with a finger.
Tables show each row as a card, with its main information at the top and the other columns, as chosen with the
columns button, below; sort them from the **Sort by** menu.

![The application on a smartphone](/docs/user-documentation/en/basics/assets/mobile-territories.webp)

## Installing the app

Installing the application on your smartphone or computer is the recommended way to use it: you open it from the home
screen or the desktop, in its own window, like any other app. On iPhone and iPad it is also needed to receive
[push notifications](notifications#push-notifications).

Right after you log in, a full-screen page offers to install it:

- on **Android** and in **Chrome** or **Edge** on computers, click **Install** and confirm;
- on **iPhone** and **iPad**, tap the **Share** button of Safari, then **Add to Home Screen**.

Click **Not now** to close it: it is offered again after 30 days. It is not shown when the app is already installed, or
when the browser cannot install it (e.g. Firefox, or Safari on a computer).

To install it later, click **Install app** in the user menu, or **Install** in the **Install the app** section of your
[profile](profile). Both appear only when the browser can install the application.
