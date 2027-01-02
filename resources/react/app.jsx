import { createRoot } from 'react-dom/client';

const rootElement = document.getElementById('react-app');
const pageProps = window.inlinesiaReactPageProps;

if (!(rootElement instanceof HTMLElement) || !pageProps) {
    throw new Error('Data halaman React tidak tersedia untuk dirender.');
}

const pageLoaders = {
    'admin-dashboard': () => import('./pages/AdminDashboardPage.jsx'),
    'admin-event-submissions': () => import('./pages/AdminEventSubmissionsPage.jsx'),
    'admin-sponsors': () => import('./pages/AdminSponsorsPage.jsx'),
    'admin-theme': () => import('./pages/AdminThemePage.jsx'),
    'admin-accounts': () => import('./pages/AdminAccountsPage.jsx'),
    'admin-account-form': () => import('./pages/AdminAccountFormPage.jsx'),
    'admin-certificates': () => import('./pages/AdminCertificatesPage.jsx'),
    home: () => import('./pages/HomePage.jsx'),
    events: () => import('./pages/EventListingPage.jsx'),
    directory: () => import('./pages/DirectoryPage.jsx'),
    'directory-club': () => import('./pages/DirectoryClubPage.jsx'),
    'directory-club-edit': () => import('./pages/DirectoryClubEditPage.jsx'),
    'directory-athlete': () => import('./pages/DirectoryAthletePage.jsx'),
    'event-registration': () => import('./pages/EventRegistrationPage.jsx'),
    login: () => import('./pages/LoginPage.jsx'),
    register: () => import('./pages/RegisterPage.jsx'),
    'verify-email': () => import('./pages/EmailVerificationPage.jsx'),
    profile: () => import('./pages/ProfilePage.jsx'),
    'guest-dashboard': () => import('./pages/GuestDashboardPage.jsx'),
    'race-order': () => import('./pages/RaceOrderPage.jsx'),
    'event-categories': () => import('./pages/EventCategoriesPage.jsx'),
    participants: () => import('./pages/ParticipantsPage.jsx'),
    'participants-notice': () => import('./pages/ParticipantsNoticePage.jsx'),
    'event-finance': () => import('./pages/EventFinancePage.jsx'),
    'event-floor-plan': () => import('./pages/EventFloorPlanPage.jsx'),
    'event-files': () => import('./pages/EventFilesPage.jsx'),
    'event-application': () => import('./pages/EventApplicationPage.jsx'),
    'event-race-day': () => import('./pages/EventRaceDayPage.jsx'),
    'event-race-bracket': () => import('./pages/EventRaceBracketPage.jsx'),
    champions: () => import('./pages/ChampionHistoryPage.jsx'),
    license: () => import('./pages/LicensePage.jsx'),
    'sponsor-web': () => import('./pages/SponsorWebPage.jsx'),
    'sponsor-event': () => import('./pages/SponsorEventPage.jsx'),
};
const loadPage = pageLoaders[rootElement.dataset.page];

if (!loadPage) {
    throw new Error(`Halaman React "${rootElement.dataset.page}" tidak tersedia.`);
}

loadPage().then(({ default: Page }) => {
    createRoot(rootElement).render(<Page {...pageProps} />);
});
