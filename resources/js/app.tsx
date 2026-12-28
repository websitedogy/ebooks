import React, { FormEvent, useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import {
    ArrowLeft, ArrowRight, BadgeCheck, BookOpen, Bookmark, Check, ChevronDown, ChevronLeft, ChevronRight,
    ChevronUp, Download, Globe2, House, Mail, MapPin, Menu, Phone, Quote, Search, Share2, X, ZoomIn, ZoomOut,
} from 'lucide-react';
import './bootstrap';

type Contributor = {
    full_name: string;
    first_name?: string | null;
    last_name?: string | null;
    orcid_id?: string | null;
    institution?: string | null;
    department?: string | null;
    city?: string | null;
    state?: string | null;
    country?: string | null;
    email?: string | null;
    biography?: string | null;
    contributor_order?: number;
    corresponding_author?: boolean;
};

type BookMaterialLink = {
    id: number;
    category: string;
    title: string | null;
    original_name: string | null;
    download_url: string;
};

type PreliminaryPage = {
    id: number;
    page_number: number;
    title: string;
    image_url: string;
};

type Book = {
    id: number;
    title: string;
    subtitle: string | null;
    subtitle_color: string | null;
    slug: string;
    book_type: 'authored' | 'edited';
    author: string;
    published_year: number;
    publication_date: string | null;
    edition_number: number | null;
    volume_number: number | null;
    issue_number: number | null;
    series_name: string | null;
    series_issn: string | null;
    publication_language: string | null;
    category: string;
    content_type: 'Book' | 'Journal';
    description: string;
    about_book: string | null;
    cover_color: string;
    isbn: string | null;
    doi: string | null;
    cover_image: string | null;
    cover_webp_url?: string | null;
    cover_alt_text: string | null;
    category_slug?: string;
    author_profiles?: Array<{ name: string; slug: string; orcid_id?: string | null; email?: string | null }>;
    seo_title?: string | null;
    meta_description?: string | null;
    canonical_url?: string | null;
    og_image?: string | null;
    meta_robots?: string | null;
    pdf_url: string | null;
    pdf_download_url: string;
    epub_download_url: string;
    publisher_name: string;
    imprint_name: string;
    publisher_website: string;
    ebook_portal: string;
    country: string;
    doi_prefix: string;
    license: string;
    citation_styles: string[];
    export_formats: string[];
    table_of_contents: string | null;
    outline_nodes?: ReaderNode[];
    ebook_isbn: string | null;
    print_isbn: string | null;
    book_authors?: Contributor[];
    volume_editors?: Contributor[];
    preliminary_pages?: PreliminaryPage[];
    book_files?: BookMaterialLink[];
};

type PublisherSettings = {
    publisher_name: string;
    imprint_name: string;
    publisher_website: string;
    ebook_portal: string;
    publisher_ringgold: string | null;
    publisher_isni: string | null;
    country: string;
    doi_prefix: string;
    default_license: string;
    citation_styles: string[];
    export_formats: string[];
};

type AuthUser = {
    name: string;
    email: string;
    avatar_url?: string | null;
    is_admin?: boolean;
};

type AuthState = {
    authenticated: boolean;
    user: AuthUser | null;
    google_client_id: string;
    google_redirect_url: string;
    google_one_tap_url: string;
    logout_url: string;
    status?: string | null;
};

type InitialCatalogFilters = {
    q?: string;
    category?: string;
    type?: string;
    year?: string;
};

type CategorySummary = {
    name: string;
    slug: string;
    description: string;
    book_count: number;
    seo_title?: string | null;
    meta_description?: string | null;
    canonical_url?: string | null;
    og_image?: string | null;
    meta_robots?: string | null;
};

type AuthorProfile = {
    name: string;
    slug: string;
    orcid_id?: string | null;
    institution?: string | null;
    department?: string | null;
    city?: string | null;
    state?: string | null;
    country?: string | null;
    biography?: string | null;
    book_count: number;
    books: Book[];
};

type PaginationMeta = {
    total: number;
    per_page: number;
    current_page: number;
    last_page: number;
    base_path: string;
};

type InitialData = {
    page?: Page;
    latestBooks?: Book[];
    popularBooks?: Book[];
    relatedBooks?: Book[];
    books?: Book[];
    paginatedBooks?: Book[];
    pagination?: PaginationMeta | null;
    filters?: InitialCatalogFilters;
    book?: Book | null;
    reader?: ReaderPayload | null;
    node?: ReaderContent | null;
    categories?: CategorySummary[];
    categoryDetail?: CategorySummary | null;
    authors?: AuthorProfile[];
    authorDetail?: AuthorProfile | null;
};

type SeoRuntimeConfig = {
    site_name: string;
    default_description: string;
    default_og_image: string;
    base_url: string;
    noindex_env: boolean;
};

type AdSensePlacement =
    | 'home_top'
    | 'home_middle'
    | 'home_bottom'
    | 'listing_top'
    | 'listing_inline'
    | 'listing_sidebar'
    | 'detail_in_content'
    | 'detail_related'
    | 'category_inline'
    | 'category_sidebar';

type AdSenseRuntimeConfig = {
    enabled: boolean;
    publisher_id: string | null;
    client_id: string | null;
    auto_ads_enabled: boolean;
    manual_ads_enabled: boolean;
    script_enabled: boolean;
    slots: Partial<Record<AdSensePlacement, string>>;
};

declare global {
    interface Window {
        rasaPublisherSettings?: PublisherSettings;
        rasaAuth?: AuthState;
        rasaInitialData?: InitialData | null;
        rasaSeoMeta?: SeoRuntimeConfig;
        rasaAdsense?: AdSenseRuntimeConfig;
        rasaAssetUrls?: {
            logoWebp: string;
            logoFallback: string;
        };
        adsbygoogle?: Array<Record<string, unknown>>;
        google?: {
            accounts?: {
                id?: {
                    initialize: (config: {
                        client_id: string;
                        callback: (response: { credential?: string }) => void;
                        auto_select?: boolean;
                        cancel_on_tap_outside?: boolean;
                        itp_support?: boolean;
                        use_fedcm_for_prompt?: boolean;
                    }) => void;
                    prompt: (listener?: (notification: {
                        isNotDisplayed?: () => boolean;
                        isSkippedMoment?: () => boolean;
                    }) => void) => void;
                };
            };
        };
    }
}

const initialAuthState: AuthState = window.rasaAuth ?? {
    authenticated: false,
    user: null,
    google_client_id: '',
    google_redirect_url: '/auth/google/redirect',
    google_one_tap_url: '/auth/google/one-tap',
    logout_url: '/logout',
    status: null,
};

const publisherSettings: PublisherSettings = window.rasaPublisherSettings ?? {
    publisher_name: 'Refined-Research & Analytical Support Associates Private Limited',
    imprint_name: 'RASA Ebooks',
    publisher_website: 'https://rasaedu.org',
    ebook_portal: 'https://www.ebooks.rasaedu.org',
    publisher_ringgold: null,
    publisher_isni: null,
    country: 'India',
    doi_prefix: '10.67511',
    default_license: 'CC BY 4.0',
    citation_styles: ['APA 7', 'MLA 9', 'Chicago 17', 'Harvard'],
    export_formats: ['bibtex', 'ris'],
};

type Page = 'home' | 'catalog' | 'categories' | 'category' | 'authors' | 'author' | 'detail' | 'reader' | 'about' | 'proposal' | 'faqs' | 'policies' | 'contact';
const initialData: InitialData | null = window.rasaInitialData ?? null;
const seoRuntime: SeoRuntimeConfig = window.rasaSeoMeta ?? {
    site_name: 'RASA Ebooks',
    default_description: 'Discover peer-reviewed open-access academic ebooks, monographs, and edited volumes from RASA Ebooks.',
    default_og_image: '/downloads/og-default.jpg',
    base_url: window.location.origin,
    noindex_env: false,
};
const adsenseRuntime: AdSenseRuntimeConfig = window.rasaAdsense ?? {
    enabled: false,
    publisher_id: null,
    client_id: null,
    auto_ads_enabled: false,
    manual_ads_enabled: false,
    script_enabled: false,
    slots: {},
};

function normalizeAdSenseClientId(publisherId: string | null | undefined): string | null {
    const normalized = (publisherId ?? '').trim().replace(/^ca-/, '');
    return /^pub-\d{16}$/.test(normalized) ? `ca-${normalized}` : null;
}

function adPlacementAvailable(placement: AdSensePlacement): boolean {
    return adsenseRuntime.manual_ads_enabled && Boolean(adsenseRuntime.slots[placement]);
}

function AdSenseUnit({
    placement,
    publisherId = adsenseRuntime.publisher_id,
    slotId = adsenseRuntime.slots[placement],
    format = 'auto',
    responsive = true,
    fullWidthResponsive = true,
    enabled = true,
    className = '',
}: {
    placement: AdSensePlacement;
    publisherId?: string | null;
    slotId?: string;
    format?: 'auto' | 'fluid' | 'rectangle' | 'horizontal' | 'vertical';
    responsive?: boolean;
    fullWidthResponsive?: boolean;
    enabled?: boolean;
    className?: string;
}) {
    const adRef = useRef<HTMLModElement | null>(null);
    const clientId = normalizeAdSenseClientId(publisherId);
    const normalizedSlotId = (slotId ?? '').trim();
    const hasValidSlot = /^\d{1,20}$/.test(normalizedSlotId);
    const canShowAd = enabled && adsenseRuntime.manual_ads_enabled && clientId !== null && hasValidSlot;

    useEffect(() => {
        const adElement = adRef.current;
        if (!canShowAd || !adElement || adElement.dataset.adsenseInitialized === 'true') return;

        const queue = window.adsbygoogle ?? [];
        window.adsbygoogle = queue;
        try {
            queue.push({});
            adElement.dataset.adsenseInitialized = 'true';
        } catch {
            adElement.dataset.adsenseError = 'true';
        }
    }, [canShowAd, placement]);

    if (!canShowAd) return null;

    return (
        <aside className={`adsense-unit ${className}`} aria-label="Advertisement" data-adsense-placement={placement}>
            <span className="adsense-label">Advertisement</span>
            <ins
                ref={adRef}
                className="adsbygoogle"
                style={{ display: 'block', width: responsive ? '100%' : undefined, minHeight: placement.endsWith('sidebar') ? 250 : 90 }}
                data-ad-client={clientId}
                data-ad-slot={normalizedSlotId}
                data-ad-format={format}
                data-full-width-responsive={String(fullWidthResponsive)}
            />
        </aside>
    );
}

const bookDetailCache = new Map<string, Book>();
const relatedBooksCache = new Map<string, Book[]>();
const catalogCache = new Map<string, Book[]>();
const readerCache = new Map<string, ReaderPayload>();
const nodeCache = new Map<string, ReaderContent>();
const bookmarksCache = new Map<string, number[]>();
const categoryDetailCache = new Map<string, { category: CategorySummary; books: Book[]; pagination: PaginationMeta }>();
const authorDetailCache = new Map<string, AuthorProfile>();
let latestBooksCache: Book[] | null = initialData?.latestBooks ?? null;
let popularBooksCache: Book[] | null = initialData?.popularBooks ?? null;
let categoriesCache: CategorySummary[] | null = initialData?.categories ?? null;
let authorsCache: AuthorProfile[] | null = initialData?.authors ?? null;

function getCatalogCacheKey(q: string, category: string, contentType: string, year: string) {
    return `${q.trim()}|${category}|${contentType}|${year}`;
}

if (initialData?.books) {
    const f = initialData.filters;
    catalogCache.set(
        getCatalogCacheKey(f?.q ?? '', f?.category ?? '', f?.type ?? 'Book', f?.year ?? ''),
        initialData.books,
    );
}
if (initialData?.book) {
    bookDetailCache.set(initialData.book.slug, initialData.book);
    if (initialData.relatedBooks) {
        relatedBooksCache.set(initialData.book.slug, initialData.relatedBooks);
    }
}
if (initialData?.categoryDetail && initialData?.books && initialData?.pagination) {
    categoryDetailCache.set(`${initialData.categoryDetail.slug}:${initialData.pagination.current_page}`, {
        category: initialData.categoryDetail,
        books: initialData.books,
        pagination: initialData.pagination,
    });
}
if (initialData?.authorDetail) {
    authorDetailCache.set(initialData.authorDetail.slug, initialData.authorDetail);
}
if (initialData?.book && initialData?.reader) {
    readerCache.set(initialData.book.slug, initialData.reader);
}
if (initialData?.book && initialData?.node) {
    nodeCache.set(`${initialData.book.slug}:${initialData.node.id}`, initialData.node);
}

function prefetchReader(slug: string) {
    if (!slug || readerCache.has(slug)) return;
    fetch(getAppPath(`api/books/${encodeURIComponent(slug)}/reader`), {
        headers: { Accept: 'application/json' },
    })
        .then(async (response) => {
            if (!response.ok) return null;
            return response.json() as Promise<{ data: ReaderPayload }>;
        })
        .then((result) => {
            if (result?.data) readerCache.set(slug, result.data);
        })
        .catch(() => {});
}

function prefetchNode(slug: string, nodeId: number) {
    const key = `${slug}:${nodeId}`;
    if (!slug || !nodeId || nodeCache.has(key)) return;
    fetch(getAppPath(`api/books/${encodeURIComponent(slug)}/reader/nodes/${nodeId}`), {
        headers: { Accept: 'application/json' },
    })
        .then(async (response) => {
            if (!response.ok) return null;
            return response.json() as Promise<{ data: ReaderContent }>;
        })
        .then((result) => {
            if (result?.data) nodeCache.set(key, result.data);
        })
        .catch(() => {});
}
const categories = ['Art & Architecture', 'History', 'Literature', 'Science', 'Social Sciences'];
const categoryDescriptions = [
    'Design, buildings, and visual culture',
    'Stories of people and the past',
    'Language, texts, and storytelling',
    'Research across the natural sciences',
    'Society, culture, and public life',
];

function slugify(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function handleSpaClick(event: React.MouseEvent<HTMLAnchorElement>, action: () => void) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }
    event.preventDefault();
    action();
}

function getViewCodeFromSearch() {
    const raw = window.location.search.replace(/^\?/, '').split('&')[0]?.split('=')[0] ?? '';
    return raw ? decodeURIComponent(raw).trim() : '';
}

function getPageFromLocation(): Page {
    const path = window.location.pathname.replace(/\/+$/, '');
    if (path.endsWith('/about')) return 'about';
    if (path.endsWith('/categories')) return 'categories';
    if (/\/categories\/[^/]+$/.test(path)) return 'category';
    if (path.endsWith('/authors')) return 'authors';
    if (/\/authors\/[^/]+$/.test(path)) return 'author';
    if (path.endsWith('/books')) return 'catalog';
    if (path.endsWith('/book-view.php')) return 'detail';
    if (path.endsWith('/chapter-view.php')) return 'reader';
    if (/\/books\/[^/]+\/(?:read|chapters\/[^/]+)$/.test(path)) return 'reader';
    if (/\/books\/[^/]+$/.test(path)) return 'detail';
    if (path.endsWith('/submit-proposal')) return 'proposal';
    if (path.endsWith('/faqs')) return 'faqs';
    if (path.endsWith('/policies')) return 'policies';
    if (path.endsWith('/contact')) return 'contact';
    return 'home';
}

function getAppBasePath() {
    const path = window.location.pathname.replace(/\/+$/, '');
    const route = path.match(/\/(?:about|categories(?:\/[^/]+)?|authors(?:\/[^/]+)?|books(?:\/[^/]+(?:\/(?:read|chapters\/[^/]+))?)?|book-view\.php|chapter-view\.php|submit-proposal|faqs|policies|contact)$/);
    return route ? path.slice(0, -route[0].length) : path;
}

function getAppPath(path: string) {
    return `${getAppBasePath()}/${path.replace(/^\/+/, '')}`;
}

function getHomePath() {
    return `${getAppBasePath()}/`;
}

function getAboutPath() {
    return `${getAppBasePath()}/about`;
}

function getCatalogPath() {
    return `${getAppBasePath()}/books`;
}

function getCategoriesPath() {
    return `${getAppBasePath()}/categories`;
}

function getCategoryPath(slug: string) {
    return `${getCategoriesPath()}/${encodeURIComponent(slug)}`;
}

function getAuthorsPath() {
    return `${getAppBasePath()}/authors`;
}

function getAuthorPath(slug: string) {
    return `${getAuthorsPath()}/${encodeURIComponent(slug)}`;
}

function getBookPath(slug: string) {
    return `${getAppBasePath()}/book-view.php?${encodeURIComponent(slug)}`;
}

function getBookReadPath(slug: string) {
    return `${getAppBasePath()}/chapter-view.php?${encodeURIComponent(slug)}`;
}

function getChapterPath(bookSlug: string, nodeSlug: string) {
    if (nodeSlug.includes('.')) {
        return `${getAppBasePath()}/chapter-view.php?${encodeURIComponent(nodeSlug)}`;
    }
    return `${getAppBasePath()}/books/${encodeURIComponent(bookSlug)}/chapters/${encodeURIComponent(nodeSlug)}`;
}

function getProposalPath() {
    return `${getAppBasePath()}/submit-proposal`;
}

function getFaqsPath() {
    return `${getAppBasePath()}/faqs`;
}

function getPoliciesPath() {
    return `${getAppBasePath()}/policies`;
}

function getContactPath() {
    return `${getAppBasePath()}/contact`;
}

function getBookSlugFromLocation() {
    const path = window.location.pathname.replace(/\/+$/, '');
    if (path.endsWith('/book-view.php')) {
        return getViewCodeFromSearch();
    }
    if (path.endsWith('/chapter-view.php')) {
        const code = getViewCodeFromSearch();
        const dotIndex = code.indexOf('.');
        return dotIndex > -1 ? code.slice(0, dotIndex) : code;
    }
    const match = path.match(/\/books\/([^/]+)(?:\/(?:read|chapters\/[^/]+))?$/);
    return match ? decodeURIComponent(match[1]) : '';
}

function getCategorySlugFromLocation() {
    const match = window.location.pathname.replace(/\/+$/, '').match(/\/categories\/([^/]+)$/);
    return match ? decodeURIComponent(match[1]) : '';
}

function getAuthorSlugFromLocation() {
    const match = window.location.pathname.replace(/\/+$/, '').match(/\/authors\/([^/]+)$/);
    return match ? decodeURIComponent(match[1]) : '';
}

function getPageNumberFromLocation() {
    const raw = new URLSearchParams(window.location.search).get('page');
    const parsed = raw ? Number.parseInt(raw, 10) : 1;
    return Number.isFinite(parsed) && parsed > 0 ? parsed : 1;
}

function getReaderNodeSlugFromLocation() {
    const path = window.location.pathname.replace(/\/+$/, '');
    if (path.endsWith('/chapter-view.php')) {
        const code = getViewCodeFromSearch();
        return code.includes('.') ? code : '';
    }
    const match = path.match(/\/books\/[^/]+\/chapters\/([^/]+)$/);
    return match ? decodeURIComponent(match[1]) : '';
}

function getPolicySectionFromLocation(): 'terms' | 'privacy' | '' {
    const section = window.location.hash.slice(1);
    return section === 'terms' || section === 'privacy' ? section : '';
}

function App() {
    const initialPage = getPageFromLocation();
    const initialQuery = initialData?.filters?.q ?? '';
    const initialCategory = initialData?.filters?.category ?? '';
    const initialType = initialData?.filters?.type ?? (['catalog', 'detail'].includes(initialPage) ? 'Book' : '');
    const initialYear = initialData?.filters?.year ?? '';
    const initialCatalogHit = initialPage === 'catalog'
        ? catalogCache.get(getCatalogCacheKey(initialQuery, initialCategory, initialType, initialYear))
        : undefined;
    const initialSlug = getBookSlugFromLocation();
    const initialBookHit = (initialPage === 'detail' || initialPage === 'reader') && initialSlug
        ? (bookDetailCache.get(initialSlug) ?? null)
        : null;
    const initialCatSlug = initialPage === 'category' ? getCategorySlugFromLocation() : '';
    const initialPageNum = getPageNumberFromLocation();
    const initialCategoryHit = initialCatSlug ? categoryDetailCache.get(`${initialCatSlug}:${initialPageNum}`) : undefined;
    const initialAuthorSlug = initialPage === 'author' ? getAuthorSlugFromLocation() : '';
    const initialAuthorHit = initialAuthorSlug ? (authorDetailCache.get(initialAuthorSlug) ?? null) : null;

    const [books, setBooks] = useState<Book[]>(() => initialCatalogHit ?? []);
    const [loading, setLoading] = useState(() => initialPage === 'catalog' && !initialCatalogHit);
    const [apiError, setApiError] = useState('');
    const [latestBooks, setLatestBooks] = useState<Book[]>(() => latestBooksCache ?? []);
    const [latestLoading, setLatestLoading] = useState(() => initialPage === 'home' && !latestBooksCache);
    const [latestError, setLatestError] = useState('');
    const [popularBooks, setPopularBooks] = useState<Book[]>(() => popularBooksCache ?? []);
    const [relatedBooks, setRelatedBooks] = useState<Book[]>(() => (initialBookHit ? (relatedBooksCache.get(initialBookHit.slug) ?? []) : []));
    const [categoriesList, setCategoriesList] = useState<CategorySummary[]>(() => categoriesCache ?? []);
    const [categoryDetail, setCategoryDetail] = useState<CategorySummary | null>(() => initialCategoryHit?.category ?? null);
    const [categoryBooks, setCategoryBooks] = useState<Book[]>(() => initialCategoryHit?.books ?? []);
    const [categoryPagination, setCategoryPagination] = useState<PaginationMeta | null>(() => initialCategoryHit?.pagination ?? null);
    const [categoryLoading, setCategoryLoading] = useState(() => initialPage === 'category' && !initialCategoryHit);
    const [authorsList, setAuthorsList] = useState<AuthorProfile[]>(() => authorsCache ?? []);
    const [authorsLoading, setAuthorsLoading] = useState(() => initialPage === 'authors' && !authorsCache);
    const [authorDetail, setAuthorDetail] = useState<AuthorProfile | null>(() => initialAuthorHit);
    const [authorLoading, setAuthorLoading] = useState(() => initialPage === 'author' && !initialAuthorHit);
    const [catalogPageNum, setCatalogPageNum] = useState<number>(() => initialPageNum);
    const [page, setPage] = useState<Page>(initialPage);
    const [selectedBook, setSelectedBook] = useState<Book | null>(initialBookHit);
    const [detailLoading, setDetailLoading] = useState(false);
    const [detailError, setDetailError] = useState('');
    const [query, setQuery] = useState(initialQuery);
    const [submittedQuery, setSubmittedQuery] = useState(initialQuery);
    const [category, setCategory] = useState(initialCategory);
    const [contentType, setContentType] = useState(initialType);
    const [year, setYear] = useState(initialYear);
    const [availableYears, setAvailableYears] = useState<number[]>(() => initialCatalogHit
        ? [...new Set(initialCatalogHit.map((book) => book.published_year))].sort((a, b) => b - a)
        : []);
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [policiesOpen, setPoliciesOpen] = useState(false);
    const [policySection, setPolicySection] = useState<'terms' | 'privacy' | ''>(getPolicySectionFromLocation);
    const [toast, setToast] = useState('');
    const [auth, setAuth] = useState<AuthState>(initialAuthState);
    const [googlePromptOpen, setGooglePromptOpen] = useState(false);
    const [googleBusy, setGoogleBusy] = useState(false);
    const [googleNotice, setGoogleNotice] = useState('');

    useEffect(() => {
        if (initialAuthState.status) {
            setToast(initialAuthState.status);
        }
    }, []);

    useEffect(() => {
        if (auth.authenticated || !auth.google_client_id) return;

        let cancelled = false;
        let initialized = false;
        const verifyCredential = async (credential: string) => {
            setGoogleBusy(true);
            setGoogleNotice('');
            try {
                const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
                const response = await fetch(getAppPath(auth.google_one_tap_url), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                    },
                    body: JSON.stringify({ credential }),
                });
                const payload = await response.json() as { data?: { user: AuthUser; csrf_token?: string }; message?: string };
                if (!response.ok || !payload.data?.user) {
                    setGoogleNotice(payload.message ?? 'Google Sign-In could not be completed.');
                    return;
                }
                if (payload.data.csrf_token) {
                    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.setAttribute('content', payload.data.csrf_token);
                }
                setAuth((current) => ({ ...current, authenticated: true, user: payload.data!.user }));
                setGooglePromptOpen(false);
                setToast(`Signed in as ${payload.data.user.name}`);
            } catch {
                setGoogleNotice('Could not reach Google Sign-In verification. Please try again.');
            } finally {
                setGoogleBusy(false);
            }
        };

        const setupOneTap = () => {
            if (cancelled || initialized) return true;
            const idClient = window.google?.accounts?.id;
            if (!idClient) return false;
            initialized = true;
            idClient.initialize({
                client_id: auth.google_client_id,
                callback: (response) => {
                    if (response.credential) void verifyCredential(response.credential);
                },
                auto_select: false,
                cancel_on_tap_outside: true,
                itp_support: true,
                use_fedcm_for_prompt: true,
            });
            idClient.prompt();
            return true;
        };

        if (!setupOneTap()) {
            const interval = window.setInterval(() => {
                if (setupOneTap()) window.clearInterval(interval);
            }, 250);
            const timeout = window.setTimeout(() => window.clearInterval(interval), 6000);
            return () => {
                cancelled = true;
                window.clearInterval(interval);
                window.clearTimeout(timeout);
            };
        }

        return () => {
            cancelled = true;
        };
    }, [auth.authenticated, auth.google_client_id, auth.google_one_tap_url, page]);

    function dismissGooglePrompt() {
        try {
            window.sessionStorage.setItem('rasa_google_prompt_dismissed', '1');
        } catch {
            // Ignore storage restrictions.
        }
        setGooglePromptOpen(false);
        setGoogleNotice('');
    }

    function continueWithGoogle() {
        if (!auth.google_client_id) {
            setGoogleNotice('Google Sign-In needs GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET configured in .env.');
            setGooglePromptOpen(true);
            return;
        }
        const redirectTarget = `${window.location.pathname}${window.location.search}`;
        const separator = auth.google_redirect_url.includes('?') ? '&' : '?';
        window.location.assign(`${getAppPath(auth.google_redirect_url)}${separator}redirect=${encodeURIComponent(redirectTarget)}`);
    }

    useEffect(() => {
        if (page !== 'catalog') return;
        const key = getCatalogCacheKey(submittedQuery, category, contentType, year);
        const cached = catalogCache.get(key);
        if (cached) {
            setBooks(cached);
            setAvailableYears((current) => current.length
                ? current
                : [...new Set(cached.map((book) => book.published_year))].sort((a, b) => b - a));
            setLoading(false);
            setApiError('');
            return;
        }

        const controller = new AbortController();
        const params = new URLSearchParams();
        if (submittedQuery.trim()) params.set('q', submittedQuery.trim());
        if (category) params.set('category', category);
        if (contentType) params.set('type', contentType);
        if (year) params.set('year', year);
        setLoading(true);
        setApiError('');
        fetch(getAppPath(`api/books?${params.toString()}`), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then(async (response) => {
                if (!response.ok) throw new Error(`The library request failed (${response.status}).`);
                return response.json() as Promise<{ data: Book[] }>;
            })
            .then((response) => {
                catalogCache.set(key, response.data);
                setBooks(response.data);
                setAvailableYears((current) => current.length
                    ? current
                    : [...new Set(response.data.map((book) => book.published_year))].sort((a, b) => b - a));
            })
            .catch((error: Error) => {
                if (error.name !== 'AbortError') setApiError(error.message);
            })
            .finally(() => {
                if (!controller.signal.aborted) setLoading(false);
            });
        return () => controller.abort();
    }, [page, submittedQuery, category, contentType, year]);

    useEffect(() => {
        if (page !== 'detail' && page !== 'reader') return;
        const slug = getBookSlugFromLocation();
        if (!slug) {
            setDetailError('The book URL is invalid.');
            return;
        }
        if (selectedBook?.slug === slug) {
            if (page === 'detail') {
                const cachedRelated = relatedBooksCache.get(slug);
                if (cachedRelated) {
                    setRelatedBooks(cachedRelated);
                } else {
                    fetch(getAppPath(`api/books/${encodeURIComponent(slug)}`), { headers: { Accept: 'application/json' } })
                        .then(async (response) => response.ok ? (response.json() as Promise<{ related?: Book[] }>) : null)
                        .then((payload) => {
                            if (payload?.related) {
                                relatedBooksCache.set(slug, payload.related);
                                setRelatedBooks(payload.related);
                            }
                        })
                        .catch(() => {});
                }
            }
            return;
        }

        const cached = bookDetailCache.get(slug);
        if (cached) {
            setSelectedBook(cached);
            setRelatedBooks(relatedBooksCache.get(slug) ?? []);
            setDetailLoading(false);
            setDetailError('');
            return;
        }

        const controller = new AbortController();
        setSelectedBook(null);
        setDetailLoading(true);
        setDetailError('');
        fetch(getAppPath(`api/books/${encodeURIComponent(slug)}`), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then(async (response) => {
                if (!response.ok) throw new Error(response.status === 404 ? 'This book could not be found.' : `The book request failed (${response.status}).`);
                return response.json() as Promise<{ data: Book; related?: Book[] }>;
            })
            .then((response) => {
                bookDetailCache.set(response.data.slug, response.data);
                if (response.related) {
                    relatedBooksCache.set(response.data.slug, response.related);
                    setRelatedBooks(response.related);
                }
                setSelectedBook(response.data);
            })
            .catch((error: Error) => {
                if (error.name !== 'AbortError') setDetailError(error.message);
            })
            .finally(() => {
                if (!controller.signal.aborted) setDetailLoading(false);
            });

        return () => controller.abort();
    }, [page, selectedBook?.slug]);

    useEffect(() => {
        if (page !== 'home') return;
        if (latestBooksCache && categoriesCache) {
            setLatestBooks(latestBooksCache);
            setCategoriesList(categoriesCache);
            setLatestLoading(false);
            return;
        }
        const controller = new AbortController();
        setLatestLoading(true);
        fetch(getAppPath('api/books/latest'), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then(async (response) => {
                if (!response.ok) throw new Error(`The latest releases request failed (${response.status}).`);
                return response.json() as Promise<{ data: Book[] }>;
            })
            .then((response) => {
                latestBooksCache = response.data;
                setLatestBooks(response.data);
            })
            .catch((error: Error) => {
                if (error.name !== 'AbortError') setLatestError(error.message);
            })
            .finally(() => {
                if (!controller.signal.aborted) setLatestLoading(false);
            });

        if (!categoriesCache) {
            fetch(getAppPath('api/categories'), { headers: { Accept: 'application/json' }, signal: controller.signal })
                .then(async (r) => r.ok ? (r.json() as Promise<{ data: CategorySummary[] }>) : null)
                .then((res) => {
                    if (res?.data) {
                        categoriesCache = res.data;
                        setCategoriesList(res.data);
                    }
                })
                .catch(() => {});
        }
        return () => controller.abort();
    }, [page]);

    useEffect(() => {
        if (page !== 'categories' && page !== 'catalog') return;
        if (page === 'categories' && !popularBooksCache) {
            fetch(getAppPath('api/books/popular'), { headers: { Accept: 'application/json' } })
                .then(async (r) => r.ok ? (r.json() as Promise<{ data: Book[] }>) : null)
                .then((res) => {
                    if (res?.data) {
                        popularBooksCache = res.data;
                        setPopularBooks(res.data);
                    }
                })
                .catch(() => {});
        }
        if (!categoriesCache) {
            fetch(getAppPath('api/categories'), { headers: { Accept: 'application/json' } })
                .then(async (r) => r.ok ? (r.json() as Promise<{ data: CategorySummary[] }>) : null)
                .then((res) => {
                    if (res?.data) {
                        categoriesCache = res.data;
                        setCategoriesList(res.data);
                    }
                })
                .catch(() => {});
        }
    }, [page]);

    useEffect(() => {
        if (page !== 'category') return;
        const slug = getCategorySlugFromLocation();
        if (!slug) return;
        const pageNum = getPageNumberFromLocation();
        const key = `${slug}:${pageNum}`;
        const hit = categoryDetailCache.get(key);
        if (hit) {
            setCategoryDetail(hit.category);
            setCategoryBooks(hit.books);
            setCategoryPagination(hit.pagination);
            setCategoryLoading(false);
            return;
        }
        const controller = new AbortController();
        setCategoryLoading(true);
        fetch(getAppPath(`api/categories/${encodeURIComponent(slug)}?page=${pageNum}`), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then(async (r) => {
                if (!r.ok) throw new Error('Category could not be loaded.');
                return r.json() as Promise<{ data: { category: CategorySummary; books: Book[]; pagination: PaginationMeta } }>;
            })
            .then(({ data }) => {
                categoryDetailCache.set(key, data);
                setCategoryDetail(data.category);
                setCategoryBooks(data.books);
                setCategoryPagination(data.pagination);
            })
            .catch(() => setCategoryDetail(null))
            .finally(() => {
                if (!controller.signal.aborted) setCategoryLoading(false);
            });
        return () => controller.abort();
    }, [page, catalogPageNum]);

    useEffect(() => {
        if (page !== 'authors') return;
        if (authorsCache) {
            setAuthorsList(authorsCache);
            setAuthorsLoading(false);
            return;
        }
        const controller = new AbortController();
        setAuthorsLoading(true);
        fetch(getAppPath('api/authors'), { headers: { Accept: 'application/json' }, signal: controller.signal })
            .then(async (r) => {
                if (!r.ok) throw new Error('Authors could not be loaded.');
                return r.json() as Promise<{ data: AuthorProfile[] }>;
            })
            .then(({ data }) => {
                authorsCache = data;
                data.forEach((a) => authorDetailCache.set(a.slug, a));
                setAuthorsList(data);
            })
            .catch(() => {})
            .finally(() => {
                if (!controller.signal.aborted) setAuthorsLoading(false);
            });
        return () => controller.abort();
    }, [page]);

    useEffect(() => {
        if (page !== 'author') return;
        const slug = getAuthorSlugFromLocation();
        if (!slug) return;
        const hit = authorDetailCache.get(slug);
        if (hit) {
            setAuthorDetail(hit);
            setAuthorLoading(false);
            return;
        }
        const controller = new AbortController();
        setAuthorLoading(true);
        fetch(getAppPath(`api/authors/${encodeURIComponent(slug)}`), { headers: { Accept: 'application/json' }, signal: controller.signal })
            .then(async (r) => {
                if (!r.ok) throw new Error('Author not found.');
                return r.json() as Promise<{ data: AuthorProfile }>;
            })
            .then(({ data }) => {
                authorDetailCache.set(slug, data);
                setAuthorDetail(data);
            })
            .catch(() => setAuthorDetail(null))
            .finally(() => {
                if (!controller.signal.aborted) setAuthorLoading(false);
            });
        return () => controller.abort();
    }, [page, authorDetail?.slug]);

    useEffect(() => {
        if (!toast) return;
        const timer = window.setTimeout(() => setToast(''), 2600);
        return () => window.clearTimeout(timer);
    }, [toast]);

    useEffect(() => {
        updateCitationMetadata(page, selectedBook);
        updateSeoHead(page, {
            book: selectedBook,
            category: categoryDetail,
            author: authorDetail,
            query: submittedQuery,
            filterCategory: category,
            filterYear: year,
            filterType: contentType,
            pageNum: catalogPageNum,
        });
    }, [page, selectedBook, categoryDetail, authorDetail, submittedQuery, category, year, contentType, catalogPageNum]);

    useEffect(() => {
        function handlePopState() {
            const nextPage = getPageFromLocation();
            const nextSlug = (nextPage === 'detail' || nextPage === 'reader') ? getBookSlugFromLocation() : '';
            setPage(nextPage);
            setSelectedBook(nextSlug ? (bookDetailCache.get(nextSlug) ?? null) : null);
            setDetailError('');
            setCatalogPageNum(getPageNumberFromLocation());
            setPolicySection(getPolicySectionFromLocation());
            if (nextPage === 'catalog' || nextPage === 'detail') setContentType('Book');
            window.scrollTo({ top: 0 });
        }

        window.addEventListener('popstate', handlePopState);
        return () => window.removeEventListener('popstate', handlePopState);
    }, []);

    function goHome() {
        const path = getHomePath();
        if (window.location.pathname !== path) window.history.pushState({}, '', path);
        setPage('home');
        setSelectedBook(null);
        setQuery('');
        setSubmittedQuery('');
        setCategory('');
        setContentType('');
        setYear('');
        setCatalogPageNum(1);
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openAbout() {
        const path = getAboutPath();
        if (window.location.pathname !== path) window.history.pushState({}, '', path);
        setPage('about');
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openCategories() {
        const path = getCategoriesPath();
        if (window.location.pathname !== path) window.history.pushState({}, '', path);
        setPage('categories');
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openCategory(slug: string, pageNum = 1) {
        const path = pageNum > 1 ? `${getCategoryPath(slug)}?page=${pageNum}` : getCategoryPath(slug);
        if (`${window.location.pathname}${window.location.search}` !== path) window.history.pushState({}, '', path);
        setCategoryDetail(categoryDetailCache.get(`${slug}:${pageNum}`)?.category ?? null);
        setCatalogPageNum(pageNum);
        setPage('category');
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openAuthors() {
        const path = getAuthorsPath();
        if (window.location.pathname !== path) window.history.pushState({}, '', path);
        setPage('authors');
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openAuthor(slug: string) {
        const path = getAuthorPath(slug);
        if (window.location.pathname !== path) window.history.pushState({}, '', path);
        setAuthorDetail(authorDetailCache.get(slug) ?? null);
        setPage('author');
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openProposal() {
        const path = getProposalPath();
        if (window.location.pathname !== path) window.history.pushState({}, '', path);
        setPage('proposal');
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openFaqs() {
        const path = getFaqsPath();
        if (window.location.pathname !== path) window.history.pushState({}, '', path);
        setPage('faqs');
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openPolicies(section?: 'terms' | 'privacy') {
        const path = `${getPoliciesPath()}${section ? `#${section}` : ''}`;
        if (`${window.location.pathname}${window.location.hash}` !== path) window.history.pushState({}, '', path);
        setPage('policies');
        setPolicySection(section ?? '');
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        if (!section) window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openContact() {
        const path = getContactPath();
        if (window.location.pathname !== path) window.history.pushState({}, '', path);
        setPage('contact');
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function goCatalog(options: { search?: string; category?: string; type?: string; pageNum?: number } = {}) {
        const nextPageNum = options.pageNum ?? 1;
        const base = getCatalogPath();
        const path = nextPageNum > 1 && !options.search && !options.category ? `${base}?page=${nextPageNum}` : base;
        if (`${window.location.pathname}${window.location.search}` !== path) window.history.pushState({}, '', path);
        setPage('catalog');
        setSelectedBook(null);
        setDetailError('');
        setQuery(options.search ?? '');
        setSubmittedQuery(options.search ?? '');
        setCategory(options.category ?? '');
        setContentType(options.type ?? 'Book');
        setYear('');
        setCatalogPageNum(nextPageNum);
        setMobileMenuOpen(false);
        setPoliciesOpen(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function submitSearch(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        goCatalog({ search: query });
    }

    function openBook(book: Book) {
        const path = getBookPath(book.slug);
        if (`${window.location.pathname}${window.location.search}` !== path) window.history.pushState({}, '', path);
        const detail = bookDetailCache.get(book.slug) ?? null;
        setSelectedBook(detail);
        setDetailLoading(!detail);
        setRelatedBooks(relatedBooksCache.get(book.slug) ?? []);
        setDetailError('');
        setPage('detail');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openReader(book: Book, nodeSlug?: string) {
        const path = nodeSlug
            ? getChapterPath(book.slug, nodeSlug)
            : getBookReadPath(book.slug);
        if (adsenseRuntime.auto_ads_enabled && adsenseRuntime.script_enabled) {
            // A document navigation removes Auto Ads state before the reader is rendered.
            window.location.assign(path);
            return;
        }
        if (`${window.location.pathname}${window.location.search}` !== path) window.history.pushState({}, '', path);
        const detail = bookDetailCache.get(book.slug) ?? null;
        setSelectedBook(detail);
        setDetailLoading(!detail);
        setDetailError('');
        setPage('reader');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function closeReader(book: Book) {
        const path = getBookPath(book.slug);
        if (adsenseRuntime.auto_ads_enabled && adsenseRuntime.script_enabled) {
            window.location.assign(path);
            return;
        }
        if (`${window.location.pathname}${window.location.search}` !== path) window.history.pushState({}, '', path);
        setPage('detail');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    return (
        <>
            <div className="announcement">
                <strong>RASA Ebooks</strong>&nbsp; · Open Access Academic Publishing · Peer Reviewed
            </div>
            <header className="site-header">
                <div className="header-inner">
                    <Brand onClick={goHome} />
                    <nav className={`main-nav ${mobileMenuOpen ? 'nav-open' : ''}`} aria-label="Main navigation">
                        <a className={`nav-link nav-home-link ${page === 'home' ? 'active' : ''}`} href={getHomePath()} onClick={(e) => handleSpaClick(e, goHome)} aria-label="Home" title="Home"><House size={17} aria-hidden="true" /><span className="nav-home-label">Home</span></a>
                        <a className={`nav-link ${page === 'about' ? 'active' : ''}`} href={getAboutPath()} onClick={(e) => handleSpaClick(e, openAbout)}>About Us</a>
                        <a className={`nav-link ${page === 'catalog' && contentType !== 'Journal' ? 'active' : ''}`} href={getCatalogPath()} onClick={(e) => handleSpaClick(e, () => goCatalog({ type: 'Book' }))}>Browse Ebooks</a>
                        <a className={`nav-link ${page === 'categories' || page === 'category' ? 'active' : ''}`} href={getCategoriesPath()} onClick={(e) => handleSpaClick(e, openCategories)}>Categories</a>
                        <a className={`nav-link ${page === 'authors' || page === 'author' ? 'active' : ''}`} href={getAuthorsPath()} onClick={(e) => handleSpaClick(e, openAuthors)}>Authors</a>
                        <a className={`nav-link ${page === 'faqs' ? 'active' : ''}`} href={getFaqsPath()} onClick={(e) => handleSpaClick(e, openFaqs)}>FAQs</a>
                        <div className={`nav-dropdown ${policiesOpen ? 'dropdown-open' : ''}`}>
                            <button type="button" className="nav-link policies-toggle" aria-expanded={policiesOpen} onClick={() => setPoliciesOpen((open) => !open)}>Policies <ChevronRight size={13} /></button>
                            {policiesOpen && (
                                <div className="policies-menu">
                                    <a href={`${getPoliciesPath()}#terms`} onClick={(e) => handleSpaClick(e, () => openPolicies('terms'))}>Terms &amp; Conditions</a>
                                    <a href={`${getPoliciesPath()}#privacy`} onClick={(e) => handleSpaClick(e, () => openPolicies('privacy'))}>Privacy Policy</a>
                                </div>
                            )}
                        </div>
                        <a className={`nav-link ${page === 'contact' ? 'active' : ''}`} href={getContactPath()} onClick={(e) => handleSpaClick(e, openContact)}>Contact Us</a>
                        <a className="nav-link nav-link-proposal" href={getProposalPath()} onClick={(e) => handleSpaClick(e, openProposal)}>Submit Proposal</a>
                        {!auth.authenticated && (
                            <button type="button" className="nav-google-btn" onClick={continueWithGoogle}>
                                <GoogleLogoIcon />
                                <span>Sign in</span>
                            </button>
                        )}
                    </nav>
                    <button className="menu-toggle" onClick={() => setMobileMenuOpen((open) => !open)} aria-label={mobileMenuOpen ? 'Close menu' : 'Open menu'} aria-expanded={mobileMenuOpen}>
                        {mobileMenuOpen ? <X size={21} /> : <Menu size={21} />}
                    </button>
                </div>
            </header>

            {apiError && <div className="error-message" role="alert">{apiError} Check that the database is running and the books table is seeded.</div>}

            {page === 'home' && (
                <HomePage
                    books={latestBooks}
                    categories={categoriesList}
                    loading={latestLoading}
                    error={latestError}
                    query={query}
                    setQuery={setQuery}
                    onSearch={submitSearch}
                    onBrowse={goCatalog}
                    onOpenCategory={openCategory}
                    onOpenCategories={openCategories}
                    onSubmitProposal={openProposal}
                    onOpen={openBook}
                    onRead={openReader}
                />
            )}
            {page === 'catalog' && (
                <CatalogPage
                    books={books}
                    loading={loading}
                    query={query}
                    setQuery={setQuery}
                    onSearch={submitSearch}
                    onBrowse={goCatalog}
                    onOpen={openBook}
                    onRead={openReader}
                    onOpenHome={goHome}
                    onOpenCategory={openCategory}
                    onOpenAuthor={openAuthor}
                    category={category}
                    setCategory={(value) => { setCatalogPageNum(1); setCategory(value); }}
                    categories={categoriesList}
                    contentType={contentType}
                    setContentType={(value) => { setCatalogPageNum(1); setContentType(value); }}
                    year={year}
                    setYear={(value) => { setCatalogPageNum(1); setYear(value); }}
                    availableYears={availableYears}
                    pageNum={catalogPageNum}
                    onPageChange={(nextPageNum) => goCatalog({ search: submittedQuery, category, type: contentType, pageNum: nextPageNum })}
                />
            )}
            {page === 'categories' && (
                <CategoriesPage
                    categories={categoriesList}
                    popularBooks={popularBooks}
                    onOpenHome={goHome}
                    onOpenCategory={openCategory}
                    onOpenBook={openBook}
                    onReadBook={openReader}
                />
            )}
            {page === 'category' && (
                <CategoryPage
                    category={categoryDetail}
                    books={categoryBooks}
                    pagination={categoryPagination}
                    loading={categoryLoading}
                    onOpenHome={goHome}
                    onOpenCategories={openCategories}
                    onOpenCategory={openCategory}
                    onOpenBook={openBook}
                    onReadBook={openReader}
                    onOpenAuthor={openAuthor}
                />
            )}
            {page === 'authors' && (
                <AuthorsPage
                    authors={authorsList}
                    loading={authorsLoading}
                    onOpenHome={goHome}
                    onOpenAuthor={openAuthor}
                />
            )}
            {page === 'author' && (
                <AuthorPage
                    author={authorDetail}
                    loading={authorLoading}
                    onOpenHome={goHome}
                    onOpenAuthors={openAuthors}
                    onOpenBook={openBook}
                    onReadBook={openReader}
                    onOpenCategory={openCategory}
                    onOpenAuthor={openAuthor}
                />
            )}
            {page === 'detail' && selectedBook && (
                <DetailPage
                    key={selectedBook.slug}
                    book={selectedBook}
                    relatedBooks={relatedBooks}
                    onHome={goHome}
                    onBack={() => goCatalog()}
                    onOpenCategory={openCategory}
                    onOpenAuthor={openAuthor}
                    onOpenBook={openBook}
                    onReadBook={openReader}
                    onReadNode={(nodeSlug) => openReader(selectedBook, nodeSlug)}
                    onRead={() => openReader(selectedBook)}
                />
            )}
            {page === 'detail' && !selectedBook && <div className={detailError ? 'error-message' : 'status-message'} role={detailError ? 'alert' : 'status'}>{detailError || (detailLoading ? 'Loading book details…' : 'Book details are unavailable.')}</div>}
            {page === 'reader' && selectedBook && (
                <ReaderPage
                    key={selectedBook.slug}
                    book={selectedBook}
                    auth={auth}
                    onBack={() => closeReader(selectedBook)}
                    onOpenAuthor={openAuthor}
                    onRequireGoogle={() => {
                        setGoogleNotice('');
                        const idClient = window.google?.accounts?.id;
                        if (auth.google_client_id && idClient) {
                            idClient.prompt((notification) => {
                                if (notification?.isNotDisplayed?.() || notification?.isSkippedMoment?.()) {
                                    setGooglePromptOpen(true);
                                }
                            });
                            return;
                        }
                        setGooglePromptOpen(true);
                    }}
                    onSessionExpired={() => {
                        setAuth((current) => ({ ...current, authenticated: false, user: null }));
                    }}
                />
            )}
            {page === 'reader' && !selectedBook && <div className={detailError ? 'error-message' : 'status-message'} role={detailError ? 'alert' : 'status'}>{detailError || (detailLoading ? 'Loading book details…' : 'Book details are unavailable.')}</div>}
            {page === 'about' && <AboutPage settings={publisherSettings} onBrowse={() => goCatalog()} />}
            {page === 'proposal' && <ProposalPage onBrowse={() => goCatalog({ type: 'Book' })} />}
            {page === 'faqs' && <FaqPage settings={publisherSettings} />}
            {page === 'policies' && <PoliciesPage section={policySection} settings={publisherSettings} />}
            {page === 'contact' && <ContactPage />}
            <Footer
                onHome={goHome}
                onBrowse={() => goCatalog({ type: 'Book' })}
                onAbout={openAbout}
                onHelp={openFaqs}
                onProposal={openProposal}
                onPolicies={openPolicies}
                onContact={openContact}
                settings={publisherSettings}
            />
            {googlePromptOpen && !auth.authenticated && (
                <aside className="google-top-right-card" role="dialog" aria-label="Sign in with Google">
                    <div className="google-top-right-head">
                        <span className="google-top-right-brand">
                            <GoogleLogoIcon />
                            <span>Sign in to RASA Ebooks</span>
                        </span>
                        <button type="button" className="google-prompt-close" onClick={dismissGooglePrompt} aria-label="Close sign in prompt">
                            <X size={15} aria-hidden="true" />
                        </button>
                    </div>
                    <p className="google-top-right-copy">Continue with Google to sync bookmarks and reading progress across devices.</p>
                    <button type="button" className="google-continue-btn" onClick={continueWithGoogle} disabled={googleBusy}>
                        <GoogleLogoIcon />
                        <span>{googleBusy ? 'Signing in…' : 'Continue with Google'}</span>
                    </button>
                    {googleNotice && <p className="google-prompt-note" role="status">{googleNotice}</p>}
                </aside>
            )}
            {toast && <div className="toast" role="status">{toast}</div>}
        </>
    );
}

function SearchBox({ query, setQuery, onSearch }: { query: string; setQuery: (value: string) => void; onSearch: (event: FormEvent<HTMLFormElement>) => void }) {
    return (
        <form className="search-box" onSubmit={onSearch} role="search">
            <Search size={19} aria-hidden="true" />
            <input value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Search books, authors, subjects..." aria-label="Search the library" />
            <button type="submit">Search</button>
        </form>
    );
}

function Brand({ onClick }: { onClick: () => void }) {
    const [logoMissing, setLogoMissing] = useState(false);
    const logoWebp = window.rasaAssetUrls?.logoWebp ?? '/downloads/logo.webp';
    const logoFallback = window.rasaAssetUrls?.logoFallback ?? '/downloads/logo.png';

    return (
        <a className="brand" href={getHomePath()} onClick={(e) => handleSpaClick(e, onClick)} aria-label="RASA Ebooks home">
            <span className="brand-mark">
                {logoMissing ? <BookOpen size={22} strokeWidth={1.7} /> : (
                    <picture>
                        <source srcSet={logoWebp} type="image/webp" />
                        <img src={logoFallback} alt="RASA Ebooks logo" width={58} height={58} loading="eager" decoding="async" fetchPriority="high" onError={() => setLogoMissing(true)} />
                    </picture>
                )}
            </span>
            <span className="brand-wordmark"><strong>RASA Ebooks</strong><small>OPEN ACCESS PUBLISHING</small></span>
        </a>
    );
}

function HomePage(props: {
    books: Book[];
    categories: CategorySummary[];
    loading: boolean;
    query: string;
    setQuery: (value: string) => void;
    error: string;
    onSearch: (event: FormEvent<HTMLFormElement>) => void;
    onBrowse: (options?: { search?: string; category?: string; type?: string }) => void;
    onOpenCategory: (slug: string) => void;
    onOpenCategories: () => void;
    onSubmitProposal: () => void;
    onOpen: (book: Book) => void;
    onRead: (book: Book) => void;
}) {
    const logoWebp = window.rasaAssetUrls?.logoWebp ?? '/downloads/logo.webp';
    const logoFallback = window.rasaAssetUrls?.logoFallback ?? '/downloads/logo.png';
    const topicItems = props.categories.length
        ? props.categories.slice(0, 8).map((cat, idx) => ({
            name: cat.name,
            slug: cat.slug,
            desc: cat.description || categoryDescriptions[idx] || 'Open-access scholarly monographs and edited volumes.',
            count: cat.book_count,
        }))
        : categories.map((topic, index) => ({
            name: topic,
            slug: slugify(topic),
            desc: categoryDescriptions[index],
            count: 0,
        }));

    const totalPublishedBooks = props.categories.reduce((sum, cat) => sum + (cat.book_count || 0), 0) || props.books.length;
    const disciplineCount = props.categories.length || categories.length;

    return (
        <main className="bjiks-home">
            <section className="bjiks-hero">
                <div className="bjiks-hero-container">
                    <div className="bjiks-hero-content">
                        <div className="bjiks-hero-left">
                            <div className="bjiks-hero-plaque">
                                <div className="bjiks-hero-plaque-inner">
                                    <span className="bjiks-plaque-kicker">OPEN ACCESS ACADEMIC PUBLISHING</span>
                                    <div className="bjiks-plaque-logo">
                                        <picture>
                                            <source srcSet={logoWebp} type="image/webp" />
                                            <img src={logoFallback} alt="RASA Ebooks emblem" width={118} height={118} loading="eager" decoding="async" fetchPriority="high" />
                                        </picture>
                                    </div>
                                    <strong className="bjiks-plaque-title">RASA Ebooks</strong>
                                    <p className="bjiks-plaque-sub">Monographs · Authored Books · Edited Volumes</p>
                                    <div className="bjiks-plaque-meta">
                                        <span>Crossref DOI</span>
                                        <span>·</span>
                                        <span>{publisherSettings.default_license}</span>
                                    </div>
                                    <div className="bjiks-plaque-publisher">
                                        <small>PUBLISHED BY</small>
                                        <span>{publisherSettings.publisher_name}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div className="bjiks-hero-right">
                            <h1>RASA Open-Access Academic Ebooks</h1>
                            <p>
                                RASA Ebooks is a peer-reviewed, open-access scholarly book publishing portal dedicated to high-impact monographs, authored books, and edited volumes. Published by {publisherSettings.publisher_name} ({publisherSettings.country}), it provides barrier-free global access to rigorous academic knowledge.
                            </p>
                            <form className="bjiks-hero-search" onSubmit={props.onSearch} role="search">
                                <Search size={16} aria-hidden="true" />
                                <input
                                    value={props.query}
                                    onChange={(event) => props.setQuery(event.target.value)}
                                    placeholder="Search books, authors, ISBN, DOI, or subjects..."
                                    aria-label="Search the library"
                                />
                                <button type="submit">Search</button>
                            </form>
                            <div className="bjiks-hero-cta">
                                <a className="bjiks-btn-gold" href={getCatalogPath()} onClick={(e) => handleSpaClick(e, () => props.onBrowse({ type: 'Book' }))}>Browse Ebooks</a>
                                <a className="bjiks-btn-outline" href={getProposalPath()} onClick={(e) => handleSpaClick(e, props.onSubmitProposal)}>Submit Proposal</a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div className="bjiks-stats-bar" aria-label="Publishing statistics">
                <div className="bjiks-stats-grid">
                    <div className="bjiks-stat-item">
                        <div className="bjiks-stat-num">{String(totalPublishedBooks).padStart(2, '0')}</div>
                        <div className="bjiks-stat-lbl">Published Titles</div>
                    </div>
                    <div className="bjiks-stat-item">
                        <div className="bjiks-stat-num">{String(disciplineCount).padStart(2, '0')}</div>
                        <div className="bjiks-stat-lbl">Disciplines Covered</div>
                    </div>
                    <div className="bjiks-stat-item">
                        <div className="bjiks-stat-num">100%</div>
                        <div className="bjiks-stat-lbl">Open Access · {publisherSettings.default_license}</div>
                    </div>
                    <div className="bjiks-stat-item">
                        <div className="bjiks-stat-num">DOI</div>
                        <div className="bjiks-stat-lbl">Crossref Registered</div>
                    </div>
                </div>
            </div>

            {props.books.length > 0 && adPlacementAvailable('home_top') && (
                <div className="adsense-band">
                    <AdSenseUnit placement="home_top" />
                </div>
            )}

            <section className="bjiks-section bjiks-bg-white" aria-label="Platform overview">
                <div className="bjiks-container">
                    <div className="bjiks-sec-header">
                        <span className="bjiks-sec-tag">PLATFORM OVERVIEW</span>
                        <h2 className="bjiks-sec-title">A &ldquo;Refined&rdquo; Scholarly Book Platform</h2>
                        <p className="bjiks-sec-sub">Scholarly publishing backed by rigorous peer review, global metadata standards, and immediate open-access dissemination.</p>
                        <div className="bjiks-gold-rule" aria-hidden="true" />
                    </div>
                    <div className="bjiks-two-col">
                        <article className="bjiks-content-block">
                            <h3>Our Mission</h3>
                            <ul className="bjiks-mission-list">
                                <li>
                                    <strong>Peer-Reviewed Scholarship:</strong>
                                    <span> Every monograph, authored book, and edited volume undergoes structured editorial screening and expert academic peer review.</span>
                                </li>
                                <li>
                                    <strong>100% Open Access:</strong>
                                    <span> Free to read chapter-by-chapter online and download in full without paywalls or subscription barriers.</span>
                                </li>
                                <li>
                                    <strong>Global Indexing &amp; Citations:</strong>
                                    <span> Crossref DOI assignment, ISBN registration, ORCID author linking, and automated APA, MLA, Chicago, Harvard, BibTeX, and RIS exports.</span>
                                </li>
                                <li>
                                    <strong>Structured Digital Reading:</strong>
                                    <span> Clean hierarchical chapters, abstracts, keywords, inline tables, and full-text in-book search designed for researchers worldwide.</span>
                                </li>
                            </ul>
                        </article>
                        <article className="bjiks-content-block bjiks-profile-block">
                            <h3>About {publisherSettings.imprint_name}</h3>
                            <dl className="bjiks-profile-list">
                                <div className="bjiks-profile-row">
                                    <dt>Publisher</dt>
                                    <dd>{publisherSettings.publisher_name.toUpperCase()}</dd>
                                </div>
                                <div className="bjiks-profile-row">
                                    <dt>Imprint</dt>
                                    <dd>{publisherSettings.imprint_name}</dd>
                                </div>
                                <div className="bjiks-profile-row">
                                    <dt>Access &amp; License</dt>
                                    <dd>Open Access · {publisherSettings.default_license}</dd>
                                </div>
                                <div className="bjiks-profile-row">
                                    <dt>Publication Types</dt>
                                    <dd>Authored Books, Monographs &amp; Edited Volumes</dd>
                                </div>
                                <div className="bjiks-profile-row">
                                    <dt>Available Formats</dt>
                                    <dd>Interactive Online Reader, PDF &amp; EPUB</dd>
                                </div>
                                <div className="bjiks-profile-row">
                                    <dt>Corporate Identity Number (CIN)</dt>
                                    <dd>U85500TS2026PTC214657</dd>
                                </div>
                                <div className="bjiks-profile-row">
                                    <dt>Registered Office Address</dt>
                                    <dd>H. No.: 12-1-503/38, Laxminagar, Lalapet, Secunderabad, Hyderabad, Telangana, India. PIN code: 500017.</dd>
                                </div>
                                <div className="bjiks-profile-row">
                                    <dt>Publisher Support Email</dt>
                                    <dd><a href="mailto:editor.ebooks@rasaedu.org">editor.ebooks@rasaedu.org</a></dd>
                                </div>
                            </dl>
                            <h4>Continuous Book Publishing</h4>
                            <p className="bjiks-profile-note">
                                Authors and academic editors are invited to submit monograph and edited volume proposals year-round.{' '}
                                <a href={getProposalPath()} onClick={(e) => handleSpaClick(e, props.onSubmitProposal)}>Submit a book proposal →</a>
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <section className="bjiks-section bjiks-bg-grey">
                <div className="bjiks-container">
                    <div className="bjiks-sec-header">
                        <span className="bjiks-sec-tag">LATEST PUBLICATIONS</span>
                        <h2 className="bjiks-sec-title">
                            <a href={getCatalogPath()} onClick={(e) => handleSpaClick(e, () => props.onBrowse({ type: 'Book' }))}>Recent Open-Access Releases</a>
                        </h2>
                        <p className="bjiks-sec-sub">Newly published peer-reviewed books available to read online and download free.</p>
                        <div className="bjiks-gold-rule" aria-hidden="true" />
                    </div>
                    {props.error ? (
                        <div className="error-message" role="alert">Could not load latest releases: {props.error}</div>
                    ) : props.loading ? (
                        <div className="status-message">Gathering the latest releases…</div>
                    ) : props.books.length > 0 ? (
                        <>
                            <LatestReleaseGrid books={props.books} onOpen={props.onOpen} onRead={props.onRead} priorityFirst />
                            <div className="bjiks-center-cta">
                                <a className="bjiks-btn-navy-outline" href={getCatalogPath()} onClick={(e) => handleSpaClick(e, () => props.onBrowse({ type: 'Book' }))}>
                                    View All Published Ebooks <ArrowRight size={15} aria-hidden="true" />
                                </a>
                            </div>
                        </>
                    ) : (
                        <div className="empty-state">No published books are available yet.</div>
                    )}
                </div>
            </section>

            {props.books.length > 0 && adPlacementAvailable('home_middle') && (
                <div className="adsense-band">
                    <AdSenseUnit placement="home_middle" />
                </div>
            )}

            <section className="bjiks-section bjiks-bg-white">
                <div className="bjiks-container">
                    <div className="bjiks-sec-header">
                        <span className="bjiks-sec-tag">AIMS &amp; SCOPE</span>
                        <h2 className="bjiks-sec-title">Browse Ebooks by Subject</h2>
                        <p className="bjiks-sec-sub">RASA Ebooks spans interdisciplinary sciences, social studies, technology, and humanities.</p>
                        <div className="bjiks-gold-rule" aria-hidden="true" />
                    </div>
                    <div className="bjiks-scope-grid">
                        {topicItems.map((topic, index) => {
                            const Icon = index % 4 === 0 ? BookOpen : index % 4 === 1 ? Globe2 : index % 4 === 2 ? BadgeCheck : Download;
                            return (
                                <a className="bjiks-scope-card" key={topic.slug} href={getCategoryPath(topic.slug)} onClick={(e) => handleSpaClick(e, () => props.onOpenCategory(topic.slug))}>
                                    <div className="bjiks-scope-icon" aria-hidden="true"><Icon size={22} strokeWidth={1.8} /></div>
                                    <h3 className="bjiks-scope-name">{topic.name}</h3>
                                    <p className="bjiks-scope-desc">{topic.desc}</p>
                                    {topic.count > 0 && <span className="bjiks-scope-count">{topic.count} {topic.count === 1 ? 'Title' : 'Titles'} →</span>}
                                </a>
                            );
                        })}
                    </div>
                    <div className="bjiks-center-cta">
                        <a className="bjiks-btn-navy-outline" href={getCategoriesPath()} onClick={(e) => handleSpaClick(e, props.onOpenCategories)}>
                            Explore All Subject Categories <ArrowRight size={15} aria-hidden="true" />
                        </a>
                    </div>
                </div>
            </section>

            <section className="bjiks-callout">
                <div className="bjiks-container bjiks-callout-inner">
                    <div>
                        <span className="bjiks-callout-tag">CALL FOR BOOK PROPOSALS</span>
                        <h2>Ready to Publish Your Research as an Open-Access Ebook?</h2>
                        <p>Submit your monograph or edited volume proposal to {publisherSettings.imprint_name} for global reach, peer review, and Crossref DOI assignment.</p>
                    </div>
                    <a className="bjiks-btn-gold" href={getProposalPath()} onClick={(e) => handleSpaClick(e, props.onSubmitProposal)}>
                        Submit Your Proposal Now <ArrowRight size={14} aria-hidden="true" />
                    </a>
                </div>
            </section>

            {props.books.length >= 4 && adPlacementAvailable('home_bottom') && (
                <div className="adsense-band">
                    <AdSenseUnit placement="home_bottom" />
                </div>
            )}
        </main>
    );
}

function splitAuthorNames(rawAuthor?: string | null): string[] {
    return (rawAuthor ?? '').split(/\r?\n|;/).map((n) => n.trim()).filter(Boolean);
}

function authorListSeparator(index: number, total: number): string {
    if (index <= 0) return '';
    if (total === 2) return ' and ';
    return index === total - 1 ? ', and ' : ', ';
}

function formatBookAuthorsText(book: Book): string {
    const names = book.author_profiles?.length
        ? book.author_profiles.map((ap) => ap.name.trim()).filter(Boolean)
        : splitAuthorNames(book.author);
    if (!names.length) return book.author;
    return names.map((name, idx) => `${authorListSeparator(idx, names.length)}${name}`).join('');
}

function LatestReleaseGrid({ books, onOpen, onRead, priorityFirst = false }: { books: Book[]; onOpen: (book: Book) => void; onRead: (book: Book) => void; priorityFirst?: boolean }) {
    return (
        <div className="book-grid latest-release-grid">
            {books.map((book, index) => (
                <article className="book-card latest-book-card" key={book.id}>
                    <div className="cover-wrap">
                        <a className="latest-cover-button" href={getBookPath(book.slug)} onClick={(e) => handleSpaClick(e, () => onOpen(book))} aria-label={`View ${book.title}`}>
                            <BookCover book={book} width={145} height={188} priority={priorityFirst && index === 0} />
                        </a>
                    </div>
                    <div className="book-info">
                        <a className="book-title" href={getBookPath(book.slug)} onClick={(e) => handleSpaClick(e, () => onOpen(book))}>{book.title}</a>
                        <div className="book-author">{formatBookAuthorsText(book)}</div>
                        <div className="latest-release-year">{book.published_year}</div>
                        <a className="button-outline latest-view-button" href={getBookPath(book.slug)} onClick={(e) => handleSpaClick(e, () => onOpen(book))}>View Book</a>
                    </div>
                </article>
            ))}
        </div>
    );
}

function BookCover({ book, width = 205, height = 290, priority = false }: { book: Book; width?: number; height?: number; priority?: boolean }) {
    const [imageFailed, setImageFailed] = useState(false);

    if (book.cover_image && !imageFailed) {
        const imgProps = {
            className: 'book-cover-image',
            src: book.cover_image,
            alt: book.cover_alt_text || `Cover of ${book.title}`,
            width,
            height,
            loading: (priority ? 'eager' : 'lazy') as 'eager' | 'lazy',
            decoding: 'async' as const,
            fetchPriority: priority ? ('high' as const) : undefined,
            onError: () => setImageFailed(true),
        };

        if (book.cover_webp_url) {
            return (
                <picture>
                    <source srcSet={book.cover_webp_url} type="image/webp" />
                    <img {...imgProps} />
                </picture>
            );
        }

        return <img {...imgProps} />;
    }

    return (
        <div className={`cover cover-${book.cover_color}`}>
            <span className="cover-label">RASA · {book.content_type}</span><strong>{book.title}</strong><small>{formatBookAuthorsText(book)}</small>
        </div>
    );
}

function getPdfUrl(book: Book) {
    const url = book.pdf_url?.trim() || book.pdf_download_url;
    return url && (/^https?:\/\//i.test(url) || (url.startsWith('/') && !url.startsWith('//'))) ? url : null;
}

function getEpubUrl(book: Book) {
    return book.epub_download_url || null;
}

function getCitationDoi(book: Book) {
    const doi = book.doi?.trim().replace(/^(?:https?:\/\/(?:dx\.)?doi\.org\/|doi:\s*)/i, '') ?? '';
    const prefix = book.doi_prefix || publisherSettings.doi_prefix;
    return new RegExp(`^${prefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\/\\S+$`, 'i').test(doi) ? doi : '';
}

function upsertMetaTag(attr: 'name' | 'property', key: string, content: string) {
    let el = document.head.querySelector<HTMLMetaElement>(`meta[${attr}="${key}"]`);
    if (!el) {
        el = document.createElement('meta');
        el.setAttribute(attr, key);
        document.head.append(el);
    }
    el.setAttribute('content', content);
}

function upsertCanonical(href: string) {
    let link = document.head.querySelector<HTMLLinkElement>('link[rel="canonical"]');
    if (!link) {
        link = document.createElement('link');
        link.rel = 'canonical';
        document.head.append(link);
    }
    link.href = href;
}

function titleWithSubtitle(title: string, subtitle?: string | null): string {
    const cleanTitle = title.trim();
    const cleanSubtitle = subtitle?.trim() ?? '';
    return cleanSubtitle && !cleanTitle.toLowerCase().includes(cleanSubtitle.toLowerCase())
        ? `${cleanTitle}: ${cleanSubtitle}`
        : cleanTitle;
}

function updateSeoHead(
    page: Page,
    ctx: {
        book: Book | null;
        category: CategorySummary | null;
        author: AuthorProfile | null;
        query: string;
        filterCategory: string;
        filterYear: string;
        filterType: string;
        pageNum: number;
    },
) {
    const siteName = seoRuntime.site_name || 'RASA Ebooks';
    const base = seoRuntime.base_url.replace(/\/+$/, '');
    const defaultRobots = seoRuntime.noindex_env
        ? 'noindex, nofollow'
        : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

    let title = `${siteName} — Open-Access Academic Publishing & Scholarly Library`;
    let description = seoRuntime.default_description;
    let canonical = `${base}/`;
    let robots = defaultRobots;

    if (page === 'about') {
        title = `About ${siteName} | Open-Access Academic Publishing`;
        description = 'Learn about RASA Ebooks, our 100% open-access academic publishing mission, peer-review standards, and Crossref DOI assignment.';
        canonical = `${base}/about`;
    } else if (page === 'catalog') {
        const isFiltered = Boolean(ctx.query.trim() || ctx.filterCategory || ctx.filterYear || (ctx.filterType && ctx.filterType !== 'Book'));
        robots = isFiltered ? 'noindex, follow' : defaultRobots;
        title = ctx.query.trim()
            ? `Search Results for "${ctx.query.trim()}" | ${siteName}`
            : `Browse Open-Access Academic Ebooks${ctx.pageNum > 1 && !isFiltered ? ` — Page ${ctx.pageNum}` : ''} | ${siteName}`;
        description = 'Explore peer-reviewed open-access ebooks, monographs, and edited volumes across disciplines in the RASA Ebooks library.';
        canonical = isFiltered
            ? (ctx.filterCategory && !ctx.query.trim() && !ctx.filterYear ? `${base}/categories/${slugify(ctx.filterCategory)}` : `${base}/books`)
            : (ctx.pageNum > 1 ? `${base}/books?page=${ctx.pageNum}` : `${base}/books`);
    } else if (page === 'categories') {
        title = `Book Subjects & Academic Categories | ${siteName}`;
        description = 'Browse peer-reviewed open-access academic Ebooks by subject category.';
        canonical = `${base}/categories`;
    } else if (page === 'category' && ctx.category) {
        const pageSuffix = ctx.pageNum > 1 ? ` — Page ${ctx.pageNum}` : '';
        title = ctx.category.seo_title
            ? `${ctx.category.seo_title}${pageSuffix}`
            : `${ctx.category.name} Open-Access Ebooks${pageSuffix} | ${siteName}`;
        description = (ctx.category.meta_description || ctx.category.description || description).slice(0, 160);
        canonical = ctx.pageNum > 1 ? `${base}/categories/${ctx.category.slug}?page=${ctx.pageNum}` : `${base}/categories/${ctx.category.slug}`;
        if (!seoRuntime.noindex_env && ctx.category.meta_robots) robots = ctx.category.meta_robots;
    } else if (page === 'authors') {
        title = `Authors & Volume Editors | ${siteName}`;
        description = `Explore researchers, authors, and volume editors publishing open-access scholarly books with ${siteName}.`;
        canonical = `${base}/authors`;
    } else if (page === 'author' && ctx.author) {
        title = `${ctx.author.name} — Author Profile & Ebooks | ${siteName}`;
        description = (ctx.author.biography || `Explore open-access scholarly books and chapters by ${ctx.author.name} on ${siteName}.`).slice(0, 160);
        canonical = `${base}/authors/${ctx.author.slug}`;
    } else if (page === 'detail' && ctx.book) {
        const displayTitle = titleWithSubtitle(ctx.book.title, ctx.book.subtitle);
        title = ctx.book.seo_title
            ? `${titleWithSubtitle(ctx.book.seo_title, ctx.book.subtitle)}`
            : `${displayTitle} | ${siteName}`;
        description = (ctx.book.meta_description || ctx.book.description || `${ctx.book.title} by ${ctx.book.author} — Open-access ${ctx.book.category} book.`).slice(0, 160);
        canonical = ctx.book.canonical_url || `${base}/book-view.php?${encodeURIComponent(ctx.book.slug)}`;
        if (!seoRuntime.noindex_env && ctx.book.meta_robots) robots = ctx.book.meta_robots;
    } else if (page === 'reader' && ctx.book) {
        const nodeSlug = getReaderNodeSlugFromLocation();
        const displayBookTitle = titleWithSubtitle(ctx.book.title, ctx.book.subtitle);
        const findNode = (nodes: ReaderNode[]): ReaderNode | null => {
            for (const node of nodes) {
                if (node.slug === nodeSlug) return node;
                const nestedNode = findNode(node.children);
                if (nestedNode) return nestedNode;
            }
            return null;
        };
        const chapter = nodeSlug ? findNode(ctx.book.outline_nodes ?? []) : null;
        const chapterTitle = chapter ? titleWithSubtitle(chapter.title, chapter.subtitle) : '';
        title = chapter
            ? `${chapterTitle} — ${displayBookTitle} | ${siteName}`
            : `Read ${displayBookTitle} Online | ${siteName}`;
        description = (ctx.book.meta_description || ctx.book.description || `Read ${displayBookTitle} online for free on ${siteName}.`).slice(0, 160);
        canonical = nodeSlug
            ? (nodeSlug.includes('.')
                ? `${base}/chapter-view.php?${encodeURIComponent(nodeSlug)}`
                : `${base}/books/${encodeURIComponent(ctx.book.slug)}/chapters/${encodeURIComponent(nodeSlug)}`)
            : `${base}/chapter-view.php?${encodeURIComponent(ctx.book.slug)}`;
    } else if (page === 'proposal') {
        title = `Submit a Book Proposal | ${siteName}`;
        canonical = `${base}/submit-proposal`;
    } else if (page === 'faqs') {
        title = `Frequently Asked Questions (FAQs) | ${siteName}`;
        canonical = `${base}/faqs`;
    } else if (page === 'policies') {
        title = `Publishing Policies, Terms & Privacy | ${siteName}`;
        canonical = `${base}/policies`;
    } else if (page === 'contact') {
        title = `Contact ${siteName} | Editorial & Support Office`;
        canonical = `${base}/contact`;
    }

    document.title = title;
    upsertMetaTag('name', 'description', description);
    upsertMetaTag('name', 'robots', robots);
    upsertCanonical(canonical);
    upsertMetaTag('property', 'og:title', title);
    upsertMetaTag('property', 'og:description', description);
    upsertMetaTag('property', 'og:url', canonical);
    upsertMetaTag('name', 'twitter:title', title);
    upsertMetaTag('name', 'twitter:description', description);
}

function updateCitationMetadata(page: Page, book: Book | null) {
    if (page !== 'detail' && page !== 'reader') {
        document.head.querySelectorAll('meta[data-rasa-citation]').forEach((meta) => meta.remove());
        return;
    }

    if (page === 'reader' || !book) return;

    const bookPeople = book.book_type === 'edited' ? (book.volume_editors ?? []) : (book.book_authors ?? []);
    const creatorNames = (bookPeople.map((person) => person.full_name).filter(Boolean).length
        ? bookPeople.map((person) => person.full_name).filter(Boolean)
        : book.author.split(/\r?\n/).map((author) => author.trim()).filter(Boolean));
    const citationTitle = titleWithSubtitle(book.title, book.subtitle);
    const publisherIsniValue = publisherSettings.publisher_isni?.trim() ?? '';
    const publisherIsni = publisherIsniValue.replace(/\s+/g, '');
    const canonicalUrl = book.canonical_url?.trim()
        ? new URL(book.canonical_url, window.location.origin).toString()
        : document.querySelector<HTMLLinkElement>('link[rel="canonical"]')?.href ?? window.location.href.split(/[?#]/)[0];
    const publicationDate = (book.publication_date?.slice(0, 10) || String(book.published_year)).replace(/-/g, '/');
    const metadata: Array<[string, string, string?]> = [
        ['citation_title', citationTitle],
        ['DC.Type', 'Book'],
        ['DC.Title', citationTitle],
        ['DC.Publisher', book.publisher_name || publisherSettings.publisher_name],
        ['DC.Date', publicationDate.replace(/\//g, '-')],
        ...creatorNames.map((author): [string, string] => ['citation_author', author]),
        ...creatorNames.map((author): [string, string] => ['DC.Creator', author]),
        ['citation_publication_date', publicationDate],
        ['citation_publisher', book.publisher_name || publisherSettings.publisher_name],
        ['citation_abstract_html_url', canonicalUrl],
    ];
    if (creatorNames.length) metadata.push(['author', creatorNames.join('; ')]);
    const isbn = book.ebook_isbn?.trim() || book.isbn?.trim() || book.print_isbn?.trim();
    if (isbn) metadata.push(['citation_isbn', isbn], ['DC.Identifier', isbn, 'ISBN']);
    if (book.series_name?.trim()) metadata.push(['citation_series_title', book.series_name.trim()]);
    if (book.series_issn?.trim()) metadata.push(['DC.Identifier', book.series_issn.trim(), 'ISSN']);
    const editionNumber = book.edition_number;
    if (editionNumber) {
        metadata.push(['citation_edition_number', String(editionNumber)]);
        metadata.push(['citation_edition', String(editionNumber)]);
    }
    if (book.publication_language?.trim()) {
        metadata.push(['citation_language', book.publication_language.trim()]);
        metadata.push(['DC.Language', book.publication_language.trim()]);
    }
    if (publisherSettings.publisher_ringgold?.trim()) {
        metadata.push(['citation_publisher_ringgold', publisherSettings.publisher_ringgold.trim()]);
    }
    if (publisherIsni) {
        metadata.push(['citation_publisher_isni', publisherIsniValue]);
        metadata.push(['citation_publisher_isni_url', `https://isni.org/isni/${publisherIsni}`]);
    }
    const doi = getCitationDoi(book);
    if (doi) metadata.push(['citation_doi', doi], ['DC.Identifier', doi, 'DOI']);
    const pdfUrl = getPdfUrl(book);
    if (pdfUrl) metadata.push(['citation_pdf_url', new URL(pdfUrl, window.location.origin).toString()]);

    document.head.querySelectorAll('meta[data-rasa-citation]').forEach((meta) => meta.remove());
    metadata.forEach(([name, content, scheme]) => {
        const meta = document.createElement('meta');
        meta.name = name;
        meta.content = content;
        if (scheme) meta.setAttribute('scheme', scheme);
        meta.dataset.rasaCitation = 'true';
        document.head.append(meta);
    });
}

function DownloadPdfButton({ book }: { book: Book }) {
    const pdfUrl = getPdfUrl(book);

    return pdfUrl ? (
        <a className="button-outline pdf-download" href={pdfUrl} download>Download PDF</a>
    ) : (
        <button className="button-outline" disabled title="PDF export is not available for this title">Download PDF</button>
    );
}

function DownloadEpubButton({ book }: { book: Book }) {
    const epubUrl = getEpubUrl(book);

    return epubUrl ? (
        <a className="button-outline" href={epubUrl} download>Download EPUB</a>
    ) : (
        <button className="button-outline" disabled title="EPUB export is not available for this title">Download EPUB</button>
    );
}

function CitationExportLinks({ book }: { book: Book }) {
    const formats = book.export_formats ?? publisherSettings.export_formats;

    return (
        <div className="citation-export-links" aria-label="Export citation">
            {formats.includes('bibtex') && <a className="button-outline" href={getAppPath(`books/${encodeURIComponent(book.slug)}/citation/bibtex`)}>Download BibTeX</a>}
            {formats.includes('ris') && <a className="button-outline" href={getAppPath(`books/${encodeURIComponent(book.slug)}/citation/ris`)}>Download RIS</a>}
        </div>
    );
}

function formatBookCitation(book: Book, style: string): React.ReactNode {
    const publisher = book.imprint_name || book.publisher_name || publisherSettings.imprint_name;
    const doi = getCitationDoi(book);
    const doiLink = doi ? ` https://doi.org/${doi}` : '';
    const people = book.book_type === 'edited'
        ? `${(book.volume_editors ?? []).map((person) => person.full_name).join(', ') || book.author} (eds.)`
        : (book.book_authors ?? []).map((person) => person.full_name).join(', ') || book.author;

    if (style === 'MLA 9') {
        return <>{people}. <em>{book.title}</em>. {publisher}, {book.published_year}.{doiLink}</>;
    }
    if (style === 'Chicago 17') {
        return <>{people}. <em>{book.title}</em>. {publisher}, {book.published_year}.{doiLink}</>;
    }
    if (style === 'Harvard') {
        return <>{people} ({book.published_year}) <em>{book.title}</em>. {publisher}.{doiLink}</>;
    }

    return <>{people} ({book.published_year}). <em>{book.title}</em>. {publisher}.{doiLink}</>;
}

function PaginationNav({
    currentPage,
    lastPage,
    basePath,
    onSelectPage,
}: {
    currentPage: number;
    lastPage: number;
    basePath: string;
    onSelectPage: (page: number) => void;
}) {
    if (lastPage <= 1) return null;
    const pages = Array.from({ length: lastPage }, (_, i) => i + 1);
    const pageHref = (p: number) => (p === 1 ? basePath : `${basePath}?page=${p}`);

    return (
        <nav className="catalog-pagination" aria-label="Pagination">
            {currentPage > 1 && (
                <a className="button-outline" href={pageHref(currentPage - 1)} onClick={(e) => handleSpaClick(e, () => onSelectPage(currentPage - 1))}>
                    <ArrowLeft size={14} /> Previous
                </a>
            )}
            <div className="catalog-pagination-pages">
                {pages.map((p) => (
                    <a
                        key={p}
                        href={pageHref(p)}
                        onClick={(e) => handleSpaClick(e, () => onSelectPage(p))}
                        className={`pagination-page-link${p === currentPage ? ' active' : ''}`}
                        aria-current={p === currentPage ? 'page' : undefined}
                    >
                        {p}
                    </a>
                ))}
            </div>
            {currentPage < lastPage && (
                <a className="button-outline" href={pageHref(currentPage + 1)} onClick={(e) => handleSpaClick(e, () => onSelectPage(currentPage + 1))}>
                    Next <ArrowRight size={14} />
                </a>
            )}
        </nav>
    );
}

function CatalogBookRow({
    book,
    onOpen,
    onRead,
    onOpenCategory,
    onOpenAuthor,
}: {
    book: Book;
    onOpen: (book: Book) => void;
    onRead: (book: Book) => void;
    onOpenCategory?: (slug: string) => void;
    onOpenAuthor?: (slug: string) => void;
}) {
    const categorySlug = book.category_slug || slugify(book.category);
    const authorProfiles: NonNullable<Book['author_profiles']> = book.author_profiles ?? splitAuthorNames(book.author).map((name) => ({ name, slug: slugify(name) }));
    const emailByName = new Map<string, string>();
    for (const contributor of [...(book.book_authors ?? []), ...(book.volume_editors ?? [])]) {
        const key = contributor.full_name.trim().toLowerCase();
        const email = contributor.email?.trim() ?? '';
        if (key && email && !emailByName.has(key)) {
            emailByName.set(key, email);
        }
    }
    const authorEmails = authorProfiles
        .map((ap) => ({
            name: ap.name,
            email: (ap.email?.trim() || emailByName.get(ap.name.trim().toLowerCase()) || '').trim(),
        }))
        .filter((entry) => entry.email !== '');

    return (
        <article className="catalog-book-row">
            <div className="catalog-row-artwork">
                <a className="catalog-row-cover-button" href={getBookPath(book.slug)} onClick={(e) => handleSpaClick(e, () => onOpen(book))} aria-label={`View ${book.title}`}>
                    <BookCover book={book} width={130} height={176} />
                </a>
            </div>
            <div className="catalog-row-info">
                <span className="book-type">
                    {book.content_type} ·{' '}
                    {onOpenCategory ? (
                        <a href={getCategoryPath(categorySlug)} onClick={(e) => handleSpaClick(e, () => onOpenCategory(categorySlug))}>{book.category}</a>
                    ) : book.category}
                </span>
                <a className="book-title" href={getBookPath(book.slug)} onClick={(e) => handleSpaClick(e, () => onOpen(book))}>{book.title}</a>
                <div className="book-author">
                    {authorProfiles.length > 0 && onOpenAuthor ? authorProfiles.map((ap, idx) => (
                        <span key={`${ap.slug}-${idx}`}>
                            {authorListSeparator(idx, authorProfiles.length)}
                            <a
                                className="detail-author-link"
                                href={getOrcidUrl(ap.orcid_id) || getAuthorPath(ap.slug)}
                                target={getOrcidUrl(ap.orcid_id) ? '_blank' : undefined}
                                rel={getOrcidUrl(ap.orcid_id) ? 'noreferrer' : undefined}
                                onClick={getOrcidUrl(ap.orcid_id) ? undefined : (e) => handleSpaClick(e, () => onOpenAuthor(ap.slug))}
                            >{ap.name}</a>
                        </span>
                    )) : formatBookAuthorsText(book)}
                </div>
                {authorEmails.length > 0 && (
                    <ul className="catalog-row-author-emails" aria-label="Author email addresses">
                        {authorEmails.map((entry, idx) => (
                            <li className="reader-author-email-row" key={`${entry.name}-email-${idx}`}>
                                <Mail size={12} aria-hidden="true" />
                                <a href={`mailto:${entry.email}`}>{entry.email}</a>
                            </li>
                        ))}
                    </ul>
                )}
                <div className="catalog-row-metadata">
                    <span><strong>Year</strong>{book.published_year}</span>
                    <span><strong>ISBN</strong>{book.isbn || 'Not provided'}</span>
                    <span><strong>Book DOI</strong>{book.doi || 'Not provided'}</span>
                </div>
                <div className="catalog-row-actions">
                    <a className="button-primary" href={getBookPath(book.slug)} onClick={(e) => handleSpaClick(e, () => onOpen(book))}>View Book <BookOpen size={15} /></a>
                    <DownloadPdfButton book={book} />
                </div>
            </div>
        </article>
    );
}

function CatalogPage(props: {
    books: Book[]; loading: boolean; query: string; setQuery: (value: string) => void;
    onSearch: (event: FormEvent<HTMLFormElement>) => void; onBrowse: (options?: { search?: string; category?: string; type?: string }) => void;
    onOpen: (book: Book) => void; onRead: (book: Book) => void; onOpenHome: () => void; onOpenCategory: (slug: string) => void; onOpenAuthor: (slug: string) => void;
    category: string; setCategory: (value: string) => void; categories: CategorySummary[]; contentType: string; setContentType: (value: string) => void;
    year: string; setYear: (value: string) => void; availableYears: number[];
    pageNum: number; onPageChange: (page: number) => void;
}) {
    const perPage = 6;
    const lastPage = Math.max(1, Math.ceil(props.books.length / perPage));
    const currentPage = Math.max(1, Math.min(props.pageNum, lastPage));
    const pagedBooks = props.books.slice((currentPage - 1) * perPage, currentPage * perPage);
    const subjectOptions = props.categories.length ? props.categories.map((cat) => cat.name) : categories;

    return (
        <main className="page-shell">
            <section className="catalog-header"><div className="catalog-header-inner">
                <nav className="breadcrumbs" aria-label="Breadcrumb"><a href={getHomePath()} onClick={(e) => handleSpaClick(e, props.onOpenHome)}>Home</a><ChevronRight size={12} /><span>Browse Ebooks</span></nav>
                <div className="page-heading"><div className="eyebrow">The RASA collection</div><h1>Browse Ebooks</h1><p>Discover peer-reviewed open-access ebooks from across disciplines.</p></div>
                <div style={{ maxWidth: 650, marginTop: 22 }}><SearchBox query={props.query} setQuery={props.setQuery} onSearch={props.onSearch} /></div>
            </div></section>
            {!props.loading && props.books.length >= 4 && (
                <div className="adsense-band">
                    <AdSenseUnit placement="listing_top" />
                </div>
            )}
            <div className="catalog-layout">
                <aside className="filter-panel" aria-label="Filter results">
                    <div className="filter-group"><h3>Content type</h3>
                        {['', 'Book', 'Journal'].map((type) => <label className="filter-option" key={type || 'all'}><input type="radio" name="type" checked={props.contentType === type} onChange={() => props.setContentType(type)} />{type || 'All content'}</label>)}
                    </div>
                    <div className="filter-group"><h3>Subject</h3>
                        <label className="filter-option"><input type="radio" name="category" checked={!props.category} onChange={() => props.setCategory('')} />All subjects</label>
                        {subjectOptions.map((subject) => <label className="filter-option" key={subject}><input type="radio" name="category" checked={props.category.toLowerCase() === subject.toLowerCase()} onChange={() => props.setCategory(subject)} />{subject}</label>)}
                    </div>
                    <div className="filter-group"><h3>Publication year</h3>
                        <select className="year-filter" value={props.year} onChange={(event) => props.setYear(event.target.value)} aria-label="Filter by publication year">
                            <option value="">All years</option>
                            {props.availableYears.map((availableYear) => <option key={availableYear} value={availableYear}>{availableYear}</option>)}
                        </select>
                    </div>
                    {!props.loading && props.books.length >= 10 && (
                        <AdSenseUnit placement="listing_sidebar" className="adsense-sidebar" format="rectangle" />
                    )}
                </aside>
                <section aria-label="Search results">
                    <div className="results-topline"><div><strong>{props.loading ? 'Searching…' : `${props.books.length} ${props.books.length === 1 ? 'title' : 'titles'}`}</strong><span> in the open collection</span></div><span>Ebooks and publications</span></div>
                    {props.loading ? <div className="status-message">Finding relevant research…</div> : pagedBooks.length ? (
                        <>
                            <div className="catalog-book-list">
                                {pagedBooks.map((book, index) => (
                                    <React.Fragment key={book.id}>
                                        <CatalogBookRow book={book} onOpen={props.onOpen} onRead={props.onRead} onOpenCategory={props.onOpenCategory} onOpenAuthor={props.onOpenAuthor} />
                                        {index === 5 && pagedBooks.length >= 10 && <AdSenseUnit placement="listing_inline" />}
                                    </React.Fragment>
                                ))}
                            </div>
                            <PaginationNav currentPage={currentPage} lastPage={lastPage} basePath={getCatalogPath()} onSelectPage={props.onPageChange} />
                        </>
                    ) : <div className="empty-state">No titles match those filters. Try another subject or search term.</div>}
                </section>
            </div>
        </main>
    );
}

function CategoriesPage({
    categories: items,
    popularBooks,
    onOpenHome,
    onOpenCategory,
    onOpenBook,
    onReadBook,
}: {
    categories: CategorySummary[];
    popularBooks: Book[];
    onOpenHome: () => void;
    onOpenCategory: (slug: string) => void;
    onOpenBook: (book: Book) => void;
    onReadBook: (book: Book) => void;
}) {
    return (
        <main className="page-shell">
            <section className="catalog-header"><div className="catalog-header-inner">
                <nav className="breadcrumbs" aria-label="Breadcrumb"><a href={getHomePath()} onClick={(e) => handleSpaClick(e, onOpenHome)}>Home</a><ChevronRight size={12} /><span>Categories</span></nav>
                <div className="page-heading"><div className="eyebrow">Academic subjects</div><h1>Ebooks by Subject</h1><p>Explore peer-reviewed open-access Ebooks organized by scholarly discipline.</p></div>
            </div></section>
            <section className="section" style={{ paddingTop: 42 }}>
                <div className="topic-grid">
                    {items.map((cat) => (
                        <a className="topic-card" key={cat.slug} href={getCategoryPath(cat.slug)} onClick={(e) => handleSpaClick(e, () => onOpenCategory(cat.slug))}>
                            <span><strong>{cat.name}</strong><small>{cat.description}</small><small style={{ marginTop: 6, color: '#142a47', fontWeight: 600 }}>{cat.book_count} {cat.book_count === 1 ? 'book' : 'books'}</small></span>
                            <ChevronRight size={18} />
                        </a>
                    ))}
                </div>
            </section>
            {popularBooks.length > 0 && (
                <section className="section" style={{ paddingTop: 0 }}>
                    <div className="section-heading"><div><h2>Featured &amp; Popular Ebooks</h2></div></div>
                    <LatestReleaseGrid books={popularBooks} onOpen={onOpenBook} onRead={onReadBook} />
                </section>
            )}
        </main>
    );
}

function CategoryPage({
    category,
    books,
    pagination,
    loading,
    onOpenHome,
    onOpenCategories,
    onOpenCategory,
    onOpenBook,
    onReadBook,
    onOpenAuthor,
}: {
    category: CategorySummary | null;
    books: Book[];
    pagination: PaginationMeta | null;
    loading: boolean;
    onOpenHome: () => void;
    onOpenCategories: () => void;
    onOpenCategory: (slug: string, pageNum?: number) => void;
    onOpenBook: (book: Book) => void;
    onReadBook: (book: Book) => void;
    onOpenAuthor: (slug: string) => void;
}) {
    if (loading) return <main className="page-shell"><div className="status-message">Loading subject collection…</div></main>;
    if (!category) return <main className="page-shell"><div className="empty-state">Subject category not found.</div></main>;
    const showSidebarAd = books.length >= 10 && adPlacementAvailable('category_sidebar');

    return (
        <main className="page-shell">
            <section className="catalog-header"><div className="catalog-header-inner">
                <nav className="breadcrumbs" aria-label="Breadcrumb">
                    <a href={getHomePath()} onClick={(e) => handleSpaClick(e, onOpenHome)}>Home</a>
                    <ChevronRight size={12} />
                    <a href={getCategoriesPath()} onClick={(e) => handleSpaClick(e, onOpenCategories)}>Categories</a>
                    <ChevronRight size={12} />
                    <span>{category.name}</span>
                </nav>
                <div className="page-heading">
                    <div className="eyebrow">Academic Subject</div>
                    <h1>{category.name} Open-Access Ebooks</h1>
                    <p>{category.description}</p>
                </div>
            </div></section>
            <section className="section" style={{ paddingTop: 36 }}>
                <div className={`category-results-layout${showSidebarAd ? ' has-sidebar' : ''}`}>
                    <div className="category-results-content">
                        {books.length ? (
                            <>
                                <div className="catalog-book-list">
                                    {books.map((book, index) => (
                                        <React.Fragment key={book.id}>
                                            <CatalogBookRow book={book} onOpen={onOpenBook} onRead={onReadBook} onOpenCategory={(slug) => onOpenCategory(slug)} onOpenAuthor={onOpenAuthor} />
                                            {index === 5 && books.length >= 10 && <AdSenseUnit placement="category_inline" />}
                                        </React.Fragment>
                                    ))}
                                </div>
                                {pagination && (
                                    <PaginationNav
                                        currentPage={pagination.current_page}
                                        lastPage={pagination.last_page}
                                        basePath={getCategoryPath(category.slug)}
                                        onSelectPage={(nextPage) => onOpenCategory(category.slug, nextPage)}
                                    />
                                )}
                            </>
                        ) : <div className="empty-state">No published books are available in {category.name} yet.</div>}
                    </div>
                    {showSidebarAd && (
                        <aside className="category-adsense-sidebar">
                            <AdSenseUnit placement="category_sidebar" className="adsense-sidebar" format="rectangle" />
                        </aside>
                    )}
                </div>
            </section>
        </main>
    );
}

function AuthorsPage({
    authors,
    loading,
    onOpenHome,
    onOpenAuthor,
}: {
    authors: AuthorProfile[];
    loading: boolean;
    onOpenHome: () => void;
    onOpenAuthor: (slug: string) => void;
}) {
    return (
        <main className="page-shell">
            <section className="catalog-header"><div className="catalog-header-inner">
                <nav className="breadcrumbs" aria-label="Breadcrumb"><a href={getHomePath()} onClick={(e) => handleSpaClick(e, onOpenHome)}>Home</a><ChevronRight size={12} /><span>Authors</span></nav>
                <div className="page-heading"><div className="eyebrow">Contributors &amp; scholars</div><h1>Authors &amp; Volume Editors</h1><p>Meet the researchers, authors, and volume editors published on RASA Ebooks.</p></div>
            </div></section>
            <section className="section" style={{ paddingTop: 42 }}>
                {loading ? <div className="status-message">Loading author directory…</div> : authors.length ? (
                    <div className="topic-grid">
                        {authors.map((author) => {
                            const orcidUrl = getOrcidUrl(author.orcid_id);

                            return (
                                <a
                                    className="topic-card"
                                    key={author.slug}
                                    href={orcidUrl || getAuthorPath(author.slug)}
                                    target={orcidUrl ? '_blank' : undefined}
                                    rel={orcidUrl ? 'noreferrer' : undefined}
                                    onClick={orcidUrl ? undefined : (e) => handleSpaClick(e, () => onOpenAuthor(author.slug))}
                                >
                                    <span>
                                        <strong>{author.name}</strong>
                                        {author.institution && <small>{author.institution}</small>}
                                        <small style={{ marginTop: 4, color: '#142a47', fontWeight: 600 }}>{author.book_count} {author.book_count === 1 ? 'publication' : 'publications'}</small>
                                    </span>
                                    <ChevronRight size={18} />
                                </a>
                            );
                        })}
                    </div>
                ) : <div className="empty-state">No published author profiles are available yet.</div>}
            </section>
        </main>
    );
}

function AuthorPage({
    author,
    loading,
    onOpenHome,
    onOpenAuthors,
    onOpenBook,
    onReadBook,
    onOpenCategory,
    onOpenAuthor,
}: {
    author: AuthorProfile | null;
    loading: boolean;
    onOpenHome: () => void;
    onOpenAuthors: () => void;
    onOpenBook: (book: Book) => void;
    onReadBook: (book: Book) => void;
    onOpenCategory: (slug: string) => void;
    onOpenAuthor: (slug: string) => void;
}) {
    if (loading) return <main className="page-shell"><div className="status-message">Loading author profile…</div></main>;
    if (!author) return <main className="page-shell"><div className="empty-state">Author profile not found.</div></main>;

    const orcidUrl = getOrcidUrl(author.orcid_id);
    const affiliation = [author.department, author.institution].filter(Boolean).join(', ');
    const location = [author.city, author.state, author.country].filter(Boolean).join(', ');

    return (
        <main className="page-shell">
            <section className="catalog-header"><div className="catalog-header-inner">
                <nav className="breadcrumbs" aria-label="Breadcrumb">
                    <a href={getHomePath()} onClick={(e) => handleSpaClick(e, onOpenHome)}>Home</a>
                    <ChevronRight size={12} />
                    <a href={getAuthorsPath()} onClick={(e) => handleSpaClick(e, onOpenAuthors)}>Authors</a>
                    <ChevronRight size={12} />
                    <span>{author.name}</span>
                </nav>
                <div className="page-heading">
                    <div className="eyebrow">Author &amp; Contributor Profile</div>
                    <h1>{orcidUrl ? <a href={orcidUrl} target="_blank" rel="noreferrer">{author.name}</a> : author.name}</h1>
                    {affiliation && <p><strong>Affiliation:</strong> {affiliation}{location ? ` · ${location}` : ''}</p>}
                    {orcidUrl && <p><strong>ORCID:</strong> <a className="detail-author-link" href={orcidUrl} target="_blank" rel="noreferrer">{author.orcid_id}</a></p>}
                    {author.biography && <p style={{ maxWidth: 780, marginTop: 12 }}>{author.biography}</p>}
                </div>
            </div></section>
            <section className="section" style={{ paddingTop: 36 }}>
                <div className="section-heading"><div><h2>Published Ebooks &amp; Volumes ({author.book_count})</h2></div></div>
                <div className="catalog-book-list">
                    {author.books.map((book) => (
                        <CatalogBookRow key={book.id} book={book} onOpen={onOpenBook} onRead={onReadBook} onOpenCategory={onOpenCategory} onOpenAuthor={onOpenAuthor} />
                    ))}
                </div>
            </section>
        </main>
    );
}

function getOrcidUrl(orcidId?: string | null): string {
    const raw = orcidId?.trim() ?? '';
    if (!raw) return '';
    const normalized = raw.replace(/^https?:\/\/orcid\.org\//i, '').replace(/^orcid:\s*/i, '');
    return /^[0-9X-]+$/i.test(normalized) ? `https://orcid.org/${normalized}` : '';
}

function getDoiUrl(rawDoi?: string | null): string {
    const raw = rawDoi?.trim() ?? '';
    if (!raw) return '';
    return /^https?:\/\//i.test(raw) ? raw : `https://doi.org/${raw.replace(/^doi:\s*/i, '')}`;
}

function renderContributorNames(people: Contributor[], fallback = '', showCorresponding = false, onOpenAuthor?: (slug: string) => void) {
    if (!people.length) {
        if (!fallback) return fallback;
        const names = splitAuthorNames(fallback);
        return names.map((name, idx) => {
            const authorSlug = slugify(name);
            return (
                <span key={`${name}-${idx}`}>
                    {authorListSeparator(idx, names.length)}
                    {onOpenAuthor && authorSlug ? (
                        <a className="detail-author-link" href={getAuthorPath(authorSlug)} onClick={(e) => handleSpaClick(e, () => onOpenAuthor(authorSlug))}>{name}</a>
                    ) : name}
                </span>
            );
        });
    }

    return people.map((person, index) => {
        const orcidUrl = getOrcidUrl(person.orcid_id);
        const authorSlug = slugify(person.full_name);

        return (
            <span key={`${person.full_name}-${person.contributor_order}-${index}`}>
                {authorListSeparator(index, people.length)}
                {orcidUrl ? (
                    <a
                        className="detail-author-link"
                        href={orcidUrl}
                        target="_blank"
                        rel="noreferrer"
                        title={`ORCID: ${person.orcid_id}`}
                    >
                        {person.full_name}
                    </a>
                ) : onOpenAuthor && authorSlug ? (
                    <a
                        className="detail-author-link"
                        href={getAuthorPath(authorSlug)}
                        onClick={(e) => handleSpaClick(e, () => onOpenAuthor(authorSlug))}
                    >
                        {person.full_name}
                    </a>
                ) : (
                    <span>{person.full_name}</span>
                )}
            </span>
        );
    });
}

function affiliationCode(index: number): string {
    return String(index + 1);
}

function linkifyReferenceTextNodes(root: HTMLElement): void {
    const doc = root.ownerDocument;
    const walker = doc.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const textNodes: Text[] = [];
    let current = walker.nextNode();
    while (current) {
        if (current.parentElement && !current.parentElement.closest('a, code, pre')) {
            textNodes.push(current as Text);
        }
        current = walker.nextNode();
    }

    const pattern = /(https?:\/\/[^\s<>"')]+|\bdoi:\s*10\.\d{4,9}\/[^\s<>"')]+)/gi;
    textNodes.forEach((textNode) => {
        const value = textNode.nodeValue ?? '';
        pattern.lastIndex = 0;
        if (!pattern.test(value)) return;
        pattern.lastIndex = 0;
        const fragment = doc.createDocumentFragment();
        let lastIndex = 0;
        let match = pattern.exec(value);
        while (match) {
            if (match.index > lastIndex) {
                fragment.append(doc.createTextNode(value.slice(lastIndex, match.index)));
            }
            const rawToken = match[0];
            const trailingMatch = rawToken.match(/[.,;:]+$/);
            const trailing = trailingMatch ? trailingMatch[0] : '';
            const cleanToken = trailing ? rawToken.slice(0, -trailing.length) : rawToken;
            const href = /^doi:\s*/i.test(cleanToken)
                ? `https://doi.org/${cleanToken.replace(/^doi:\s*/i, '')}`
                : cleanToken;
            const anchor = doc.createElement('a');
            anchor.href = href;
            anchor.target = '_blank';
            anchor.rel = 'noopener noreferrer';
            anchor.textContent = href;
            fragment.append(anchor);
            if (trailing) fragment.append(doc.createTextNode(trailing));
            lastIndex = match.index + rawToken.length;
            match = pattern.exec(value);
        }
        if (lastIndex < value.length) {
            fragment.append(doc.createTextNode(value.slice(lastIndex)));
        }
        textNode.replaceWith(fragment);
    });
}

function trimLeadingReferenceNoise(entry: HTMLElement): void {
    const walker = entry.ownerDocument.createTreeWalker(entry, NodeFilter.SHOW_TEXT);
    const firstText = walker.nextNode() as Text | null;
    if (firstText?.nodeValue) {
        let cleaned = firstText.nodeValue.replace(/^[\s\u00a0]+/, '');
        cleaned = cleaned.replace(/^(?:\[\d+\]|\d{1,3}[.)])[\s\u00a0]+(?=[A-Z][A-Za-z'’-]+,\s)/, '');
        firstText.nodeValue = cleaned;
    }
    const textNodes: Text[] = [];
    const reverseWalker = entry.ownerDocument.createTreeWalker(entry, NodeFilter.SHOW_TEXT);
    let node = reverseWalker.nextNode();
    while (node) {
        textNodes.push(node as Text);
        node = reverseWalker.nextNode();
    }
    const lastText = textNodes[textNodes.length - 1];
    if (lastText?.nodeValue) {
        lastText.nodeValue = lastText.nodeValue.replace(/[\s\u00a0]+$/, '');
    }
}

function formatApa7ReferencesHtml(rawHtml: string): string {
    if (!rawHtml.trim() || typeof DOMParser === 'undefined') return rawHtml;
    const doc = new DOMParser().parseFromString(rawHtml, 'text/html');
    const output = doc.createElement('div');

    const pushEntryNodes = (nodes: Node[]) => {
        if (!nodes.length) return;
        const p = doc.createElement('p');
        p.className = 'apa7-ref-entry';
        nodes.forEach((n) => p.append(n.cloneNode(true)));
        trimLeadingReferenceNoise(p);
        if ((p.textContent ?? '').replace(/[\s\u00a0]/g, '') === '' && !p.querySelector('img')) return;
        linkifyReferenceTextNodes(p);
        output.append(p);
    };

    const splitOnLineBreaks = (container: HTMLElement) => {
        let bucket: Node[] = [];
        Array.from(container.childNodes).forEach((child) => {
            if (child.nodeType === Node.ELEMENT_NODE && (child as Element).tagName === 'BR') {
                pushEntryNodes(bucket);
                bucket = [];
            } else {
                bucket.push(child);
            }
        });
        pushEntryNodes(bucket);
    };

    let inlineBucket: Node[] = [];
    Array.from(doc.body.childNodes).forEach((child) => {
        if (child.nodeType === Node.ELEMENT_NODE) {
            const el = child as HTMLElement;
            if (/^H[1-6]$/.test(el.tagName)) {
                pushEntryNodes(inlineBucket);
                inlineBucket = [];
                output.append(el.cloneNode(true));
                return;
            }
            if (el.tagName === 'UL' || el.tagName === 'OL') {
                pushEntryNodes(inlineBucket);
                inlineBucket = [];
                Array.from(el.querySelectorAll(':scope > li')).forEach((li) => splitOnLineBreaks(li as HTMLElement));
                return;
            }
            if (el.tagName === 'P' || el.tagName === 'DIV' || el.tagName === 'BLOCKQUOTE') {
                pushEntryNodes(inlineBucket);
                inlineBucket = [];
                splitOnLineBreaks(el);
                return;
            }
            if (el.tagName === 'BR') {
                pushEntryNodes(inlineBucket);
                inlineBucket = [];
                return;
            }
        }
        inlineBucket.push(child);
    });
    pushEntryNodes(inlineBucket);

    return output.innerHTML || rawHtml;
}

function ReaderInlineAuthors({
    contributors,
    fallback,
    onOpenAuthor,
    showBiosByDefault = false,
    showEmails = false,
    hideBios = false,
    afterEmails,
}: {
    contributors: Contributor[];
    fallback?: string;
    onOpenAuthor?: (slug: string) => void;
    showBiosByDefault?: boolean;
    showEmails?: boolean;
    hideBios?: boolean;
    afterEmails?: React.ReactNode;
}) {
    const [biosExpanded, setBiosExpanded] = useState(showBiosByDefault);

    if (!contributors.length) {
        if (!fallback && !afterEmails) return null;
        return (
            <div className="reader-authors-byline">
                {fallback && (
                    <div className="reader-authors-inline">
                        {renderContributorNames([], fallback, false, onOpenAuthor)}
                    </div>
                )}
                {afterEmails}
            </div>
        );
    }

    const sorted = [...contributors].sort((a, b) => (a.contributor_order ?? 0) - (b.contributor_order ?? 0));
    const uniqueAffiliations: string[] = [];
    const personAffiliationLetters = sorted.map((person) => {
        const location = [person.city, person.state, person.country].filter(Boolean).join(', ');
        const line = [person.department, person.institution, location]
            .map((part) => part?.trim())
            .filter(Boolean)
            .join(', ');
        if (!line) return '';
        let idx = uniqueAffiliations.indexOf(line);
        if (idx === -1) {
            uniqueAffiliations.push(line);
            idx = uniqueAffiliations.length - 1;
        }
        return affiliationCode(idx);
    });

    const contributorsWithBios = hideBios ? [] : sorted.filter((person) => Boolean(person.biography?.trim()));
    const contributorsWithEmails = showEmails ? sorted.filter((person) => Boolean(person.email?.trim())) : [];

    return (
        <div className="reader-authors-byline">
            <div className="reader-authors-inline">
                {sorted.map((person, index) => {
                    const orcidUrl = getOrcidUrl(person.orcid_id);
                    const authorSlug = slugify(person.full_name);
                    const letter = personAffiliationLetters[index];
                    const isLast = index === sorted.length - 1;
                    return (
                        <span className="reader-author-inline-item" key={`${person.full_name}-${person.contributor_order ?? index}-${index}`}>
                            <span className="reader-author-entry">
                                {onOpenAuthor && authorSlug ? (
                                    <a href={getAuthorPath(authorSlug)} onClick={(e) => handleSpaClick(e, () => onOpenAuthor(authorSlug))}>{person.full_name}</a>
                                ) : orcidUrl ? (
                                    <a href={orcidUrl} target="_blank" rel="noreferrer" title={`ORCID: ${person.orcid_id}`}>{person.full_name}</a>
                                ) : (
                                    <span className="reader-author-inline-name">{person.full_name}</span>
                                )}
                                {letter && <sup className="reader-author-sup">{letter}</sup>}
                                {orcidUrl && (
                                    <a
                                        className="reader-author-orcid-badge"
                                        href={orcidUrl}
                                        target="_blank"
                                        rel="noreferrer"
                                        title={`ORCID: ${person.orcid_id}`}
                                        aria-label={`${person.full_name} ORCID profile`}
                                    >
                                        iD
                                    </a>
                                )}
                            </span>
                            {!isLast && <span className="reader-author-comma" aria-hidden="true">,</span>}
                        </span>
                    );
                })}
            </div>
            {uniqueAffiliations.length > 0 && (
                <ol className="reader-affiliations-list">
                    {uniqueAffiliations.map((aff, idx) => (
                        <li className="reader-affiliation-row" key={aff}>
                            <sup className="reader-affiliation-code">{affiliationCode(idx)}</sup>
                            <span>{aff}</span>
                        </li>
                    ))}
                </ol>
            )}
            {contributorsWithEmails.length > 0 && (
                <ul className="reader-author-emails-list" aria-label="Author email addresses">
                    {contributorsWithEmails.map((person, idx) => {
                        const email = person.email!.trim();
                        return (
                            <li className="reader-author-email-row" key={`${person.full_name}-email-${idx}`}>
                                <Mail size={13} aria-hidden="true" />
                                <a href={`mailto:${email}`}>{email}</a>
                            </li>
                        );
                    })}
                </ul>
            )}
            {afterEmails}
            {contributorsWithBios.length > 0 && (
                <div className="reader-author-bios-block">
                    {!showBiosByDefault && (
                        <button
                            type="button"
                            className="reader-authors-toggle"
                            aria-expanded={biosExpanded}
                            onClick={() => setBiosExpanded((current) => !current)}
                        >
                            <span>{biosExpanded ? 'Hide author biographies' : 'Author biographies'}</span>
                            {biosExpanded ? <ChevronUp size={14} aria-hidden="true" /> : <ChevronDown size={14} aria-hidden="true" />}
                        </button>
                    )}
                    {biosExpanded && (
                        <div className="reader-authors-drawer">
                            {contributorsWithBios.map((person, idx) => (
                                <p className="reader-author-bio-item" key={`${person.full_name}-bio-${idx}`}>
                                    <strong>{person.full_name}:</strong> {person.biography}
                                </p>
                            ))}
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}

function DetailPage({
    book,
    relatedBooks,
    onHome,
    onBack,
    onOpenCategory,
    onOpenAuthor,
    onOpenBook,
    onReadBook,
    onReadNode,
    onRead,
}: {
    book: Book;
    relatedBooks: Book[];
    onHome: () => void;
    onBack: () => void;
    onOpenCategory: (slug: string) => void;
    onOpenAuthor: (slug: string) => void;
    onOpenBook: (book: Book) => void;
    onReadBook: (book: Book) => void;
    onReadNode?: (nodeSlug: string) => void;
    onRead: () => void;
}) {
    const [activeTab, setActiveTab] = useState<'Overview' | 'Contents' | 'Citation'>('Overview');

    useEffect(() => {
        prefetchReader(book.slug);
    }, [book.slug]);
    const citationStyles = book.citation_styles?.length ? book.citation_styles : publisherSettings.citation_styles;
    const [citationStyle, setCitationStyle] = useState(citationStyles[0] ?? 'APA 7');
    const contents = book.table_of_contents?.split(/\r?\n/).map((line) => line.trim()).filter(Boolean) ?? [];
    const renderOutline = (nodes: ReaderNode[]) => nodes.map((node) => {
        const depth = Math.max(node.depth, 1);
        const fontSize = Math.max(11, 16 - ((depth - 1) * 0.6));
        const { prefix, text } = splitIndexedTitle(node.title, node.index_number, node.depth);
        const prefixLabel = formatOutlinePrefixLabel(prefix, depth);
        const chapterHref = getChapterPath(book.slug, node.slug);
        return (
            <li key={node.id} className={`detail-outline-item detail-outline-item--level-${depth}`}>
                <div className="detail-outline-row" style={{ fontSize: `${fontSize}px`, fontWeight: depth === 1 ? 700 : depth <= 3 ? 600 : 500 }}>
                    {onReadNode ? (
                        <a
                            href={chapterHref}
                            className="detail-outline-link"
                            onClick={(event) => handleSpaClick(event, () => onReadNode(node.slug))}
                        >
                            {prefixLabel && <span className="detail-outline-index">{prefixLabel}</span>}
                            <span>{text}</span>
                        </a>
                    ) : (
                        <>
                            {prefixLabel && <span className="detail-outline-index">{prefixLabel}</span>}
                            <span>{text}</span>
                        </>
                    )}
                </div>
                {node.children.length > 0 && <ol className="detail-outline-list">{renderOutline(node.children)}</ol>}
            </li>
        );
    });
    const people = book.book_type === 'edited'
        ? (book.volume_editors?.length ? book.volume_editors : (book.book_authors ?? []))
        : (book.book_authors ?? []);
    const peopleAffiliationLines = people.map((person) => [
        person.department,
        person.institution,
        person.city,
        person.state,
        person.country,
    ].map((value) => value?.trim()).filter(Boolean).join(', '));
    const peopleWithInstitutions = people
        .map((person, index) => ({ person, affiliation: peopleAffiliationLines[index] }))
        .filter(({ affiliation }) => Boolean(affiliation));
    const uniqueAffiliations = [...new Set(peopleWithInstitutions.map(({ affiliation }) => affiliation))];
    const peopleLabel = book.book_type === 'edited' ? 'Volume Editors' : 'Authors';
    const categorySlug = book.category_slug || slugify(book.category);
    const doiUrl = getDoiUrl(book.doi);
    const publicationDate = book.publication_date?.slice(0, 10).replace(/-/g, '/') || book.published_year;
    const publicationMetadata: Array<{ label: string; value: React.ReactNode }> = [];
    const editionNumber = book.edition_number;
    if (editionNumber != null) publicationMetadata.push({ label: 'Edition', value: editionNumber });
    if (book.volume_number != null) publicationMetadata.push({ label: 'Volume', value: book.volume_number });
    if (book.ebook_isbn) publicationMetadata.push({ label: 'eISBN', value: book.ebook_isbn });
    if (book.doi && doiUrl) {
        publicationMetadata.push({
            label: 'DOI',
            value: <a href={doiUrl} target="_blank" rel="noreferrer">{book.doi.replace(/^(?:https?:\/\/(?:dx\.)?doi\.org\/|doi:\s*)/i, '')}</a>,
        });
    }
    if (book.publication_language) {
        publicationMetadata.push({
            label: 'Language',
            value: `${book.publication_language.charAt(0).toUpperCase()}${book.publication_language.slice(1)}`,
        });
    }
    if (publicationDate) publicationMetadata.push({ label: 'Published On', value: publicationDate });
    publicationMetadata.push({
        label: 'Published by',
        value: (book.publisher_name || publisherSettings.publisher_name).toUpperCase(),
    });

    return (
        <main className="page-shell">
            <section className="hero detail-hero">
                <div className="detail-hero-inner">
                    <div className="detail-hero-copy">
                        <nav className="breadcrumbs detail-hero-breadcrumbs" aria-label="Breadcrumb">
                            <a href={getHomePath()} onClick={(e) => handleSpaClick(e, onHome)}>Home</a>
                            <ChevronRight size={12} />
                            <a href={getCatalogPath()} onClick={(e) => handleSpaClick(e, onBack)}>Browse Ebooks</a>
                            <ChevronRight size={12} />
                            <a href={getCategoryPath(categorySlug)} onClick={(e) => handleSpaClick(e, () => onOpenCategory(categorySlug))}>{book.category}</a>
                            <ChevronRight size={12} />
                            <span>{titleWithSubtitle(book.title, book.subtitle)}</span>
                        </nav>
                        <h1>{book.title}</h1>
                        {book.subtitle && <p className="detail-hero-subtitle" style={book.subtitle_color ? { color: book.subtitle_color } : undefined}>{book.subtitle}</p>}
                        <div className="detail-hero-contributor-role">{peopleLabel}</div>
                        <div className="detail-hero-contributors">
                            {people.length > 0 ? people.map((person, index) => {
                                const orcidUrl = getOrcidUrl(person.orcid_id);
                                const authorSlug = slugify(person.full_name);
                                const affiliationIndex = uniqueAffiliations.indexOf(peopleAffiliationLines[index]);

                                return (
                                    <span className="detail-hero-contributor" key={`${person.full_name}-${person.contributor_order ?? index}-${index}`}>
                                        {index > 0 && <span className="detail-hero-contributor-separator">·</span>}
                                        {orcidUrl ? (
                                            <a className="detail-hero-author-link" href={orcidUrl} target="_blank" rel="noreferrer">{person.full_name}</a>
                                        ) : authorSlug ? (
                                            <a className="detail-hero-author-link" href={getAuthorPath(authorSlug)} onClick={(e) => handleSpaClick(e, () => onOpenAuthor(authorSlug))}>{person.full_name}</a>
                                        ) : (
                                            <span>{person.full_name}</span>
                                        )}
                                        {affiliationIndex !== -1 && (
                                            <sup className="detail-hero-affiliation-code">{affiliationCode(affiliationIndex)}</sup>
                                        )}
                                        {orcidUrl && (
                                            <a className="detail-hero-orcid" href={orcidUrl} target="_blank" rel="noreferrer" aria-label={`ORCID profile for ${person.full_name}`} title={`ORCID: ${person.orcid_id}`}>
                                                iD
                                            </a>
                                        )}
                                    </span>
                                );
                            }) : renderContributorNames(people, book.author, false, onOpenAuthor)}
                        </div>
                        {peopleWithInstitutions.length > 0 && (
                            <p className="detail-hero-affiliations">
                                {uniqueAffiliations.map((affiliation, index) => (
                                    <span key={affiliation}>
                                        <strong>{affiliationCode(index)}.</strong> {affiliation}
                                        </span>
                                ))}
                            </p>
                        )}
                        {publicationMetadata.length > 0 && (
                            <dl className="detail-publication-metadata detail-hero-publication-metadata" aria-label="Book publication details">
                                {publicationMetadata.map((item) => (
                                    <div key={item.label}>
                                        <dt>{item.label}</dt>
                                        <dd>{item.value}</dd>
                                    </div>
                                ))}
                            </dl>
                        )}
                    </div>
                </div>
            </section>
            <section className="detail-layout">
                <div className="detail-cover"><BookCover book={book} width={190} height={270} priority /></div>
                <div className="detail-copy">
                    <div className="eyebrow">{book.content_type} · <a href={getCategoryPath(categorySlug)} onClick={(e) => handleSpaClick(e, () => onOpenCategory(categorySlug))}>{book.category}</a></div>
                    <h1 className="detail-layout-title">{book.title}</h1>
                    {book.subtitle && <p className="detail-subtitle" style={book.subtitle_color ? { color: book.subtitle_color } : undefined}>{book.subtitle}</p>}
                    {(people.length > 0 || book.author) && (
                        <div className="detail-copy-authors">
                            <span className="detail-copy-authors-label">{peopleLabel}</span>
                            <ReaderInlineAuthors
                                contributors={people}
                                fallback={book.author}
                                onOpenAuthor={onOpenAuthor}
                                showEmails
                                hideBios
                            />
                        </div>
                    )}
                    {publicationMetadata.length > 0 && (
                        <dl className="detail-publication-metadata" aria-label="Publication details">
                            {publicationMetadata.map((item) => (
                                <div key={item.label}>
                                    <dt>{item.label}</dt>
                                    <dd>{item.value}</dd>
                                </div>
                            ))}
                        </dl>
                    )}
                    <div className="detail-facts">
                        <div className="detail-fact"><span>Published</span><strong>{publicationDate}</strong></div>
                        <div className="detail-fact"><span>License</span><strong>{book.license}</strong></div>
                        <div className="detail-fact"><span>Access</span><strong>Open Access</strong></div>
                    </div>
                    <div className="detail-actions">
                        <a className="button-primary" href={getBookReadPath(book.slug)} onClick={(e) => handleSpaClick(e, onRead)}>Read Online <BookOpen size={15} /></a>
                        <DownloadPdfButton book={book} />
                        <DownloadEpubButton book={book} />
                    </div>
                    {(book.description ?? '').trim().length >= 300 && <AdSenseUnit placement="detail_in_content" />}
                </div>
                <aside className="detail-side-tabs" aria-label="Book details tabs">
                    <div className="detail-side-tabs-header">
                        <div className="detail-tab-list detail-tab-list--inline" role="tablist" aria-label="Book information">
                            {(['Overview', 'Contents', 'Citation'] as const).map((tab) => (
                                <button
                                    key={tab}
                                    type="button"
                                    id={`book-tab-${tab.toLowerCase()}`}
                                    role="tab"
                                    aria-selected={activeTab === tab}
                                    aria-controls="book-tab-panel"
                                    className={activeTab === tab ? 'active' : ''}
                                    onClick={() => setActiveTab(tab)}
                                >
                                    {tab}
                                </button>
                            ))}
                        </div>
                    </div>
                    <div className="detail-tab-panel detail-tab-panel--inline detail-side-tab-panel" id="book-tab-panel" role="tabpanel" aria-labelledby={`book-tab-${activeTab.toLowerCase()}`}>
                        {activeTab === 'Overview' && (
                            <div className="detail-inline-section">
                                <h2>About this book</h2>
                                {book.about_book?.trim() && <p className="detail-about-book-text">{book.about_book}</p>}
                                <div className="detail-overview-meta">
                                    <p><strong>Subject:</strong> <a href={getCategoryPath(categorySlug)} onClick={(e) => handleSpaClick(e, () => onOpenCategory(categorySlug))}>{book.category}</a></p>
                                    <p><strong>Publisher:</strong> {book.publisher_name}</p>
                                    <p><strong>Imprint:</strong> {book.imprint_name}</p>
                                    <p><strong>Country:</strong> {book.country}</p>
                                    <p><strong>License:</strong> {book.license}</p>
                                    <p><strong>Publisher website:</strong> <a href={book.publisher_website} target="_blank" rel="noreferrer">{book.publisher_website}</a></p>
                                </div>
                                {!!book.book_files?.length && <section className="detail-overview-files"><h3>Book Files</h3><ul>{book.book_files.map((file) => <li key={file.id}><a href={getAppPath(file.download_url)}>{file.title || file.category}: {file.original_name || 'Download file'}</a></li>)}</ul></section>}
                            </div>
                        )}
                        {activeTab === 'Contents' && (
                            <div className="detail-inline-section">
                                <h2>Contents</h2>
                                {book.outline_nodes?.length ? <ol className="detail-outline-list">{renderOutline(book.outline_nodes)}</ol> : contents.length ? <ol>{contents.map((item, index) => <li key={`${index}-${item}`}>{item}</li>)}</ol> : <p>Table of contents information is not available for this title yet.</p>}
                            </div>
                        )}
                        {activeTab === 'Citation' && (
                            <div className="detail-inline-section detail-citation-inline">
                                <h2>Citation</h2>
                                <div className="detail-citation-control">
                                    <label htmlFor="citation-style">Citation style</label>
                                    <select id="citation-style" value={citationStyle} onChange={(event) => setCitationStyle(event.target.value)}>{citationStyles.map((style) => <option key={style}>{style}</option>)}</select>
                                </div>
                                <p className="detail-citation-text">{formatBookCitation(book, citationStyle)}</p>
                                <p><strong>DOI:</strong> {doiUrl ? <a href={doiUrl} target="_blank" rel="noreferrer">{book.doi}</a> : 'Not provided'}</p>
                                <p><strong>ISBN:</strong> {book.isbn || 'Not provided'}</p>
                                <CitationExportLinks book={book} />
                            </div>
                        )}
                    </div>
                </aside>
            </section>
            {relatedBooks.length > 0 && (
                <section className="section" style={{ paddingTop: 0 }}>
                    <div className="section-heading">
                        <div><h2>Related Open-Access Ebooks</h2><p>More scholarly titles in {book.category} and across the RASA Ebooks collection.</p></div>
                        <a className="link-button" href={getCategoryPath(categorySlug)} onClick={(e) => handleSpaClick(e, () => onOpenCategory(categorySlug))}>More in {book.category} <ArrowRight size={15} /></a>
                    </div>
                    <LatestReleaseGrid books={relatedBooks} onOpen={onOpenBook} onRead={onReadBook} />
                    {relatedBooks.length >= 4 && <AdSenseUnit placement="detail_related" />}
                </section>
            )}
        </main>
    );
}

type ReaderNode = {
    id: number;
    slug: string;
    title: string;
    node_type: string;
    depth: number;
    index_number?: string;
    subtitle?: string | null;
    chapter_number?: number | null;
    page_start?: number | null;
    page_end?: number | null;
    abstract?: string | null;
    keywords?: string[];
    has_references?: boolean;
    children: ReaderNode[];
};

type ReaderPayload = {
    book: {
        title: string;
        slug: string;
        subtitle?: string | null;
        subtitle_color?: string | null;
        author: string;
        published_year: number;
        publication_date?: string | null;
        description: string;
        doi?: string | null;
        isbn?: string | null;
        ebook_isbn?: string | null;
        volume_number?: number | null;
        edition_number?: number | null;
        publication_language?: string | null;
        license?: string | null;
        publisher_name?: string | null;
        imprint_name?: string | null;
        citation_styles?: string[];
        preliminary_pages?: PreliminaryPage[];
        book_references: string | null;
    };
    nodes: ReaderNode[];
    progress: { node_id: number | null; progress_percent: number; scroll_position: number } | null;
};

type ReaderContent = {
    id: number;
    slug: string;
    title: string;
    depth?: number;
    index_number?: string;
    node_type: string;
    content_html: string | null;
    references_html: string | null;
    citation_author: string;
    authors: Contributor[];
    citation_publication_date: string;
    citation_isbn: string | null;
    citation_doi: string | null;
    citation_pdf_url: string | null;
    chapter_document_url: string | null;
    chapter_document_name: string | null;
    chapter_number: number | null;
    subtitle: string | null;
    page_start: number | null;
    page_end: number | null;
    abstract: string | null;
    keywords: string[];
};
type ReaderSearchResult = { id: number; title: string; node_type: string; depth: number; index_number?: string };
type InlineHeading = { id: string; title: string; level: number };

function formatOutlineDisplayNumber(indexNumber?: string, depth?: number): string {
    const num = indexNumber?.trim() ?? '';
    if (!num) return '';
    if ((depth ?? 1) >= 2 && num.startsWith('1.')) {
        return num.slice(2);
    }
    return num;
}

function formatOutlinePrefixLabel(displayNum: string, depth?: number): string {
    if (!displayNum) return '';
    if ((depth ?? 1) === 1) return `Chapter ${displayNum}:`;
    return displayNum.includes('.') ? displayNum : `${displayNum}.`;
}

function splitIndexedTitle(title: string, indexNumber?: string, depth?: number): { prefix: string; text: string } {
    const rawNum = indexNumber?.trim() ?? '';
    if (!rawNum) return { prefix: '', text: title };
    const legacyPrefix = depth === 1
        ? /^(?:chapter\s+\d+\b\s*[:.]?\s*|\d+\.\s*)/i
        : /^\d+(?:\.\d+)*\.?\s+/;
    const text = title.replace(legacyPrefix, '').trim();

    return { prefix: formatOutlineDisplayNumber(rawNum, depth), text: text || title };
}

const HEADING_NUMBER_PREFIX_RE = /^(?:\d{1,2}\.(?:\d{1,2}(?:\.\d{1,2})*)?\.?\s+)/;

function rewriteHeadingNumber(heading: HTMLHeadingElement, formattedNum: string): string {
    const rawTitle = heading.textContent?.trim() ?? '';
    if (!rawTitle) return '';
    const cleanTitle = rawTitle.replace(HEADING_NUMBER_PREFIX_RE, '').trim() || rawTitle;

    const walker = heading.ownerDocument.createTreeWalker(heading, NodeFilter.SHOW_TEXT);
    let firstTextNode: Text | null = null;
    while (walker.nextNode()) {
        const node = walker.currentNode as Text;
        if ((node.nodeValue ?? '').trim() !== '') {
            firstTextNode = node;
            break;
        }
    }

    if (firstTextNode && firstTextNode.nodeValue !== null) {
        const leadingWs = firstTextNode.nodeValue.match(/^\s*/)?.[0] ?? '';
        const stripped = firstTextNode.nodeValue.slice(leadingWs.length).replace(HEADING_NUMBER_PREFIX_RE, '');
        firstTextNode.nodeValue = `${formattedNum} ${stripped}`;
    } else {
        heading.prepend(`${formattedNum} `);
    }

    return `${formattedNum} ${cleanTitle}`;
}

function buildIndexedChapterContent(
    contentHtml: string,
    nodeIndexNumber?: string,
    outlineLevel = 1,
): { html: string; headings: InlineHeading[] } {
    const doc = new DOMParser().parseFromString(contentHtml ?? '', 'text/html');
    const rawNum = nodeIndexNumber?.trim() ?? '';
    const basePrefix = outlineLevel === 1
        ? (rawNum === '1' ? '' : rawNum)
        : formatOutlineDisplayNumber(rawNum, outlineLevel);
    const shouldNumber = rawNum !== '';

    let h2Count = 0;
    let h3Count = 0;
    let h4Count = 0;
    const headings: InlineHeading[] = [];

    for (const heading of Array.from(doc.body.querySelectorAll<HTMLHeadingElement>('h2[id], h3[id], h4[id]'))) {
        const level = Number(heading.tagName.slice(1));
        const rawTitle = heading.textContent?.trim() ?? '';
        if (!rawTitle) continue;

        if (!shouldNumber) {
            headings.push({ id: heading.id, title: rawTitle, level });
            continue;
        }

        let formattedNum = '';
        if (level === 2) {
            h2Count += 1;
            h3Count = 0;
            h4Count = 0;
            formattedNum = basePrefix ? `${basePrefix}.${h2Count}` : `${h2Count}.`;
        } else if (level === 3) {
            if (h2Count === 0) h2Count = 1;
            h3Count += 1;
            h4Count = 0;
            formattedNum = basePrefix ? `${basePrefix}.${h2Count}.${h3Count}` : `${h2Count}.${h3Count}`;
        } else {
            if (h2Count === 0) h2Count = 1;
            if (h3Count === 0) h3Count = 1;
            h4Count += 1;
            formattedNum = basePrefix ? `${basePrefix}.${h2Count}.${h3Count}.${h4Count}` : `${h2Count}.${h3Count}.${h4Count}`;
        }

        const updatedTitle = rewriteHeadingNumber(heading, formattedNum);
        headings.push({ id: heading.id, title: updatedTitle || rawTitle, level });
    }

    return { html: doc.body.innerHTML, headings };
}

function flattenReaderNodes(nodes: ReaderNode[]): ReaderNode[] {
    return nodes.flatMap((node) => [node, ...flattenReaderNodes(node.children)]);
}

function findReaderAncestors(nodes: ReaderNode[], targetId: number, ancestors: number[] = []): number[] | null {
    for (const node of nodes) {
        if (node.id === targetId) return ancestors;
        const path = findReaderAncestors(node.children, targetId, [...ancestors, node.id]);
        if (path !== null) return path;
    }

    return null;
}

const PRELIM_ZOOM_LEVELS = [0.85, 1.0, 1.2, 1.4, 1.65, 1.9, 2.2] as const;

function PreliminaryPageViewer({
    pages,
    bookTitle,
    authorLink,
}: {
    pages: PreliminaryPage[];
    bookTitle: string;
    authorLink?: { name: string; institution: string; orcid: string };
}) {
    const [spreadStart, setSpreadStart] = useState(0);
    const [isSinglePage, setIsSinglePage] = useState(() => (
        typeof window !== 'undefined' && typeof window.matchMedia === 'function'
            ? window.matchMedia('(max-width: 760px)').matches
            : false
    ));
    const defaultZoomIndex = 1;
    const [zoomIndex, setZoomIndex] = useState<number>(defaultZoomIndex);
    const [turnDirection, setTurnDirection] = useState<'next' | 'prev' | ''>('');
    const [turning, setTurning] = useState(false);
    const [flipPages, setFlipPages] = useState<{ front: PreliminaryPage; back: PreliminaryPage | null } | null>(null);
    const scrollFrameRef = useRef<HTMLDivElement | null>(null);

    const zoom = PRELIM_ZOOM_LEVELS[zoomIndex] ?? 1;

    useEffect(() => {
        if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') return;
        const mql = window.matchMedia('(max-width: 760px)');
        const update = () => setIsSinglePage(mql.matches);
        update();
        mql.addEventListener('change', update);
        return () => mql.removeEventListener('change', update);
    }, []);

    useEffect(() => {
        setZoomIndex(defaultZoomIndex);
    }, [isSinglePage]);

    useEffect(() => {
        setSpreadStart(0);
        setZoomIndex(defaultZoomIndex);
        setTurnDirection('');
        setTurning(false);
        setFlipPages(null);
        if (scrollFrameRef.current) {
            scrollFrameRef.current.scrollLeft = 0;
        }
    }, [bookTitle, pages.length]);

    useEffect(() => {
        [-2, -1, 0, 1, 2, 3].forEach((offset) => {
            const candidate = pages[spreadStart + offset];
            if (!candidate) return;
            const preload = new Image();
            preload.src = getAppPath(candidate.image_url);
        });
    }, [spreadStart, pages]);

    useEffect(() => {
        if (!turning) return;
        const timer = window.setTimeout(() => {
            setTurning(false);
            setFlipPages(null);
        }, 650);
        return () => window.clearTimeout(timer);
    }, [turning, spreadStart]);

    if (!pages.length) return null;

    const step = isSinglePage ? 1 : 2;
    const leftPage = pages[spreadStart] ?? pages[0];
    const rightPage = isSinglePage ? null : (pages[spreadStart + 1] ?? null);
    const canGoPrev = spreadStart > 0;
    const canGoNext = spreadStart + step < pages.length;

    function stepSpread(delta: number) {
        if (turning) return;
        const nextStart = Math.max(0, Math.min(pages.length - 1, spreadStart + delta));
        if (nextStart === spreadStart) return;
        const currentLeft = pages[spreadStart] ?? pages[0];
        const currentRight = isSinglePage ? null : (pages[spreadStart + 1] ?? null);
        const nextLeft = pages[nextStart] ?? pages[0];
        const previousRight = pages[spreadStart - 1] ?? null;
        const front = delta > 0 ? currentRight ?? currentLeft : currentLeft;
        const back = delta > 0 ? nextLeft : previousRight;
        setFlipPages({ front, back });
        setTurnDirection(delta > 0 ? 'next' : 'prev');
        setTurning(true);
        setSpreadStart(nextStart);
    }

    const rangeLabel = rightPage
        ? `Pages ${leftPage.page_number}–${rightPage.page_number} of ${pages.length}`
        : `Page ${leftPage.page_number} of ${pages.length}`;

    const zoomPercent = Math.round(zoom * 100);
    const canZoomOut = zoomIndex > 0;
    const canZoomIn = zoomIndex < PRELIM_ZOOM_LEVELS.length - 1;

    return (
        <section className="preliminary-viewer" aria-label="Book pages">
            <div className="preliminary-toolbar">
                <span className="preliminary-page-count">{rangeLabel}</span>
                <div className="preliminary-zoom-controls" role="group" aria-label="Page zoom controls">
                    <button
                        type="button"
                        className="preliminary-zoom-btn"
                        aria-label="Zoom out"
                        title="Zoom out"
                        disabled={!canZoomOut}
                        onClick={() => setZoomIndex((current) => Math.max(0, current - 1))}
                    >
                        <ZoomOut size={15} strokeWidth={1.9} />
                        <span>Zoom Out</span>
                    </button>
                    <button
                        type="button"
                        className="preliminary-zoom-level"
                        aria-label={`Zoom ${zoomPercent} percent, click to reset`}
                        title="Reset zoom"
                        onClick={() => setZoomIndex(defaultZoomIndex)}
                    >
                        {zoomPercent}%
                    </button>
                    <button
                        type="button"
                        className="preliminary-zoom-btn"
                        aria-label="Zoom in"
                        title="Zoom in"
                        disabled={!canZoomIn}
                        onClick={() => setZoomIndex((current) => Math.min(PRELIM_ZOOM_LEVELS.length - 1, current + 1))}
                    >
                        <ZoomIn size={15} strokeWidth={1.9} />
                        <span>Zoom In</span>
                    </button>
                </div>
            </div>
            <div className="preliminary-stage-row">
                <button
                    type="button"
                    className="preliminary-nav-btn"
                    aria-label={isSinglePage ? 'Previous page' : 'Previous pages'}
                    disabled={!canGoPrev}
                    onClick={() => stepSpread(-step)}
                >
                    <ChevronLeft size={26} strokeWidth={1.6} />
                </button>
                <div
                    ref={scrollFrameRef}
                    className={`preliminary-scroll-frame${zoom > 1 ? ' is-zoomed' : ''}`}
                >
                    <div
                        className={`book-spread${isSinglePage ? ' book-spread--single' : ''}`}
                        style={{ '--prelim-zoom': String(zoom) } as React.CSSProperties}
                    >
                        <div className="book-spread-page book-spread-left">
                            <img
                                src={getAppPath(leftPage.image_url)}
                                alt={`${bookTitle} — ${leftPage.title}`}
                            />
                        </div>
                        {!isSinglePage && (
                            <div className="book-spread-page book-spread-right">
                                {rightPage ? (
                                    <img
                                        src={getAppPath(rightPage.image_url)}
                                        alt={`${bookTitle} — ${rightPage.title}`}
                                    />
                                ) : (
                                    <div className="book-spread-blank" aria-hidden="true" />
                                )}
                            </div>
                        )}
                        {turning && flipPages && (
                            <div className={`book-page-flip book-page-flip--${turnDirection}`} aria-hidden="true">
                                <img className="book-page-flip-front" src={getAppPath(flipPages.front.image_url)} alt="" />
                                {flipPages.back && <img className="book-page-flip-back" src={getAppPath(flipPages.back.image_url)} alt="" />}
                            </div>
                        )}
                    </div>
                </div>
                <button
                    type="button"
                    className="preliminary-nav-btn"
                    aria-label={isSinglePage ? 'Next page' : 'Next pages'}
                    disabled={!canGoNext}
                    onClick={() => stepSpread(step)}
                >
                    <ChevronRight size={26} strokeWidth={1.6} />
                </button>
            </div>
            {authorLink && spreadStart === 0 && (
                <p className="preliminary-author-credit">
                    <span>{authorLink.name}</span>
                    <span>{authorLink.institution}</span>
                    <a href={getOrcidUrl(authorLink.orcid)} target="_blank" rel="noreferrer">
                        ORCID: {authorLink.orcid}
                    </a>
                </p>
            )}
        </section>
    );
}

function GoogleLogoIcon() {
    return (
        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.4h6.5c-.3 1.5-1.1 2.8-2.4 3.6v3h3.9c2.3-2.1 3.5-5.2 3.5-8.7Z" />
            <path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-2.9l-3.9-3c-1.1.7-2.5 1.2-4.1 1.2-3.1 0-5.8-2.1-6.8-5H1.2v3.1C3.2 21.4 7.3 24 12 24Z" />
            <path fill="#FBBC05" d="M5.2 14.3c-.2-.7-.4-1.5-.4-2.3s.1-1.6.4-2.3V6.6H1.2C.4 8.2 0 10.1 0 12s.4 3.8 1.2 5.4l4-3.1Z" />
            <path fill="#EA4335" d="M12 4.7c1.8 0 3.4.6 4.6 1.8l3.5-3.5C18 1.1 15.2 0 12 0 7.3 0 3.2 2.6 1.2 6.6l4 3.1c1-2.9 3.7-5 6.8-5Z" />
        </svg>
    );
}

function resolveInitialReaderState(bookSlug: string, cachedReader: ReaderPayload | null) {
    if (!cachedReader) {
        return {
            currentNodeId: null as number | null,
            expandedNodeIds: [] as number[],
            activePane: (getReaderNodeSlugFromLocation() ? 'chapter' : 'preliminary') as 'preliminary' | 'chapter',
            scrollPosition: 0,
            initialContent: null as ReaderContent | null,
        };
    }
    const flattened = flattenReaderNodes(cachedReader.nodes);
    const urlSlug = getReaderNodeSlugFromLocation();
    const urlNode = flattened.find((node) => node.slug === urlSlug);
    const savedNode = flattened.find((node) => node.id === cachedReader.progress?.node_id);
    const initialNode = urlNode ?? savedNode ?? flattened[0] ?? null;
    const hasPrelim = (cachedReader.book.preliminary_pages?.length ?? 0) > 0;
    const initialNodeId = initialNode?.id ?? null;

    return {
        currentNodeId: initialNodeId,
        expandedNodeIds: initialNode
            ? Array.from(new Set([
                ...(findReaderAncestors(cachedReader.nodes, initialNode.id) ?? []),
                initialNode.id,
            ]))
            : [],
        activePane: (urlNode ? 'chapter' : (hasPrelim ? 'preliminary' : 'chapter')) as 'preliminary' | 'chapter',
        scrollPosition: cachedReader.progress?.scroll_position ?? 0,
        initialContent: initialNodeId ? (nodeCache.get(`${bookSlug}:${initialNodeId}`) ?? null) : null,
    };
}

function ReaderPage({
    book,
    auth,
    onBack,
    onOpenAuthor,
    onRequireGoogle,
    onSessionExpired,
}: {
    book: Book;
    auth: AuthState;
    onBack: () => void;
    onOpenAuthor?: (slug: string) => void;
    onRequireGoogle: () => void;
    onSessionExpired: () => void;
}) {
    const cachedReader = readerCache.get(book.slug) ?? null;
    const initialReaderState = useMemo(() => resolveInitialReaderState(book.slug, cachedReader), [book.slug, cachedReader]);
    const bookmarkCacheKey = `${auth.user?.email ?? ''}:${book.slug}`;
    const [reader, setReader] = useState<ReaderPayload | null>(cachedReader);
    const [currentNodeId, setCurrentNodeId] = useState<number | null>(initialReaderState.currentNodeId);
    const [expandedNodeIds, setExpandedNodeIds] = useState<number[]>(initialReaderState.expandedNodeIds);
    const [content, setContent] = useState<ReaderContent | null>(initialReaderState.initialContent);
    const [contentLoading, setContentLoading] = useState(false);
    const [loading, setLoading] = useState(!cachedReader);
    const [error, setError] = useState('');
    const [query, setQuery] = useState('');
    const [searchResults, setSearchResults] = useState<ReaderSearchResult[]>([]);
    const [bookmarks, setBookmarks] = useState<number[]>(() => auth.authenticated ? (bookmarksCache.get(bookmarkCacheKey) ?? []) : []);
    const [progressError, setProgressError] = useState('');
    const [scrollPosition, setScrollPosition] = useState(initialReaderState.scrollPosition);
    const [activePane, setActivePane] = useState<'preliminary' | 'chapter'>(initialReaderState.activePane);
    const [panelHidden, setPanelHidden] = useState(() => window.matchMedia('(max-width: 820px)').matches);
    const [citeOpen, setCiteOpen] = useState(false);
    const [citationStyle, setCitationStyle] = useState(() => (book.citation_styles?.[0] || publisherSettings.citation_styles[0] || 'APA 7'));
    const [shareCopied, setShareCopied] = useState(false);
    const [activeHeadingId, setActiveHeadingId] = useState<string>('');
    const stageRef = useRef<HTMLDivElement | null>(null);
    const nodes = reader ? flattenReaderNodes(reader.nodes) : [];
    const bookLastPage = nodes.reduce((lastPage, node) => Math.max(lastPage, node.page_end ?? 0), 0);
    const currentIndex = nodes.findIndex((node) => node.id === currentNodeId);
    const selectedNode = nodes.find((node) => node.id === currentNodeId);
    const activeChapterId = selectedNode
        ? (selectedNode.depth === 1
            ? selectedNode.id
            : (reader ? findReaderAncestors(reader.nodes, selectedNode.id)?.[0] ?? null : null))
        : null;
    const outlineLevel = Math.max(content?.depth ?? 1, 1);
    const HeadingTag = outlineLevel <= 6 ? `h${outlineLevel}` as 'h1' | 'h2' | 'h3' | 'h4' | 'h5' | 'h6' : 'div';
    const headingFontSize = outlineLevel <= 5
        ? [30, 23, 20, 17, 16][outlineLevel - 1]
        : Math.max(14, 16 - ((outlineLevel - 5) * 0.5));
    const headingStyle = {
        marginLeft: outlineLevel === 1 ? '0px' : `${Math.min((outlineLevel - 1) * 18, 96)}px`,
        fontSize: `${headingFontSize}px`,
        fontWeight: outlineLevel === 1 ? 700 : outlineLevel <= 3 ? 600 : 500,
    };
    const indexedContentTitle = content
        ? splitIndexedTitle(content.title, content.index_number, content.depth)
        : { prefix: '', text: '' };
    const headingText = outlineLevel === 1
        ? indexedContentTitle.text
        : (indexedContentTitle.prefix
            ? `${formatOutlinePrefixLabel(indexedContentTitle.prefix, content?.depth)} ${indexedContentTitle.text}`
            : indexedContentTitle.text);
    const getCsrfToken = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const hasRestoredInitialPosition = useRef(false);
    const { chapterBodyHtml, inlineHeadings } = useMemo(() => {
        if (!content) return { chapterBodyHtml: '', inlineHeadings: [] as InlineHeading[] };
        const parsed = buildIndexedChapterContent(content.content_html ?? '', content.index_number, outlineLevel);
        const headings: InlineHeading[] = [];
        if (outlineLevel === 1 && content.abstract) headings.push({ id: 'chapter-abstract', title: 'Abstract', level: 2 });
        headings.push(...parsed.headings);
        if (content.references_html) headings.push({ id: 'chapter-references', title: 'References', level: 2 });
        if (currentIndex === nodes.length - 1 && reader?.book.book_references) {
            headings.push({ id: 'book-references', title: 'Book-level References', level: 2 });
        }
        return { chapterBodyHtml: parsed.html, inlineHeadings: headings };
    }, [content, outlineLevel, currentIndex, nodes.length, reader?.book.book_references]);

    const formattedChapterReferencesHtml = useMemo(
        () => (content?.references_html ? formatApa7ReferencesHtml(content.references_html) : ''),
        [content?.references_html],
    );
    const formattedBookReferencesHtml = useMemo(
        () => (reader?.book.book_references ? formatApa7ReferencesHtml(reader.book.book_references) : ''),
        [reader?.book.book_references],
    );

    useEffect(() => {
        setCiteOpen(false);
        setShareCopied(false);
    }, [currentNodeId]);

    useEffect(() => {
        function syncNodeFromHistory() {
            if (!reader) return;
            const nodeSlug = getReaderNodeSlugFromLocation();
            if (!nodeSlug) {
                setActivePane(reader.book.preliminary_pages?.length ? 'preliminary' : 'chapter');
                return;
            }
            const targetNode = nodes.find((item) => item.slug === nodeSlug);
            if (targetNode) {
                setActivePane('chapter');
                setCurrentNodeId(targetNode.id);
            }
        }
        window.addEventListener('popstate', syncNodeFromHistory);
        return () => window.removeEventListener('popstate', syncNodeFromHistory);
    }, [reader, nodes]);

    const metaBook = reader?.book;
    const readerEdition = metaBook?.edition_number;
    const displayBookTitle = metaBook?.title || book.title;
    const displayBookSubtitle = metaBook?.subtitle ?? book.subtitle;
    const displayBookSubtitleColor = metaBook?.subtitle_color ?? book.subtitle_color;
    const displayPubDate = metaBook?.publication_date || String(metaBook?.published_year || book.publication_date || book.published_year);
    const displayIsbn = content?.citation_isbn || metaBook?.isbn || book.isbn;
    const displayDoi = content?.citation_doi || metaBook?.doi || book.doi || '';
    const displayDoiUrl = getDoiUrl(displayDoi);
    const displayLicense = metaBook?.license || book.license || 'Open Access';
    const displayPublisherName = metaBook?.publisher_name || book.publisher_name || publisherSettings.publisher_name;
    const chapterPageRange = content && (content.page_start !== null || content.page_end !== null)
        ? `${content.page_start ?? '—'}–${content.page_end ?? '—'}`
        : '';
    const chapterIsbn = content?.citation_isbn || metaBook?.ebook_isbn || metaBook?.isbn || book.isbn || '';
    const citationStylesList = metaBook?.citation_styles?.length
        ? metaBook.citation_styles
        : (book.citation_styles?.length ? book.citation_styles : publisherSettings.citation_styles);
    const logoWebp = window.rasaAssetUrls?.logoWebp ?? '/downloads/logo.webp';
    const logoFallback = window.rasaAssetUrls?.logoFallback ?? '/downloads/logo.png';

    function handleShareChapter() {
        const url = window.location.href;
        if (navigator.share) {
            void navigator.share({ title: headingText || displayBookTitle, url }).catch(() => {});
            return;
        }
        if (navigator.clipboard?.writeText) {
            void navigator.clipboard.writeText(url).then(() => {
                setShareCopied(true);
                window.setTimeout(() => setShareCopied(false), 2000);
            }).catch(() => {});
        }
    }

    useEffect(() => {
        const cached = readerCache.get(book.slug);
        if (cached) {
            const state = resolveInitialReaderState(book.slug, cached);
            setReader(cached);
            setActivePane(state.activePane);
            setCurrentNodeId(state.currentNodeId);
            setExpandedNodeIds(state.expandedNodeIds);
            setScrollPosition(state.scrollPosition);
            setContent(state.initialContent);
            setLoading(false);
            setError('');
            return;
        }

        const controller = new AbortController();
        setLoading(true);
        setError('');
        fetch(getAppPath(`api/books/${encodeURIComponent(book.slug)}/reader`), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then(async (response) => {
                if (!response.ok) throw new Error(response.status === 404 ? 'This title is not currently published.' : `The reader could not be opened (${response.status}).`);
                return response.json() as Promise<{ data: ReaderPayload }>;
            })
            .then(({ data }) => {
                readerCache.set(book.slug, data);
                const state = resolveInitialReaderState(book.slug, data);
                setReader(data);
                setActivePane(state.activePane);
                setCurrentNodeId(state.currentNodeId);
                setExpandedNodeIds(state.expandedNodeIds);
                setScrollPosition(state.scrollPosition);
            })
            .catch((requestError: Error) => {
                if (requestError.name !== 'AbortError') setError(requestError.message);
            })
            .finally(() => {
                if (!controller.signal.aborted) setLoading(false);
            });
        return () => controller.abort();
    }, [book.slug]);

    useEffect(() => {
        if (!auth.authenticated) {
            setBookmarks([]);
            return;
        }
        const cached = bookmarksCache.get(bookmarkCacheKey);
        if (cached) {
            setBookmarks(cached);
            return;
        }
        fetch(getAppPath(`api/books/${encodeURIComponent(book.slug)}/reader/bookmarks`), {
            headers: { Accept: 'application/json' },
        }).then(async (response) => {
            if (response.status === 401 || response.status === 419) {
                onSessionExpired();
                return;
            }
            if (!response.ok) throw new Error(`Bookmarks could not be loaded (${response.status}).`);
            const result = await response.json() as { data: Array<{ id: number }> };
            const ids = result.data.map((node) => node.id);
            bookmarksCache.set(bookmarkCacheKey, ids);
            setBookmarks(ids);
        }).catch((requestError: Error) => setProgressError(requestError.message));
    }, [auth.authenticated, book.slug, bookmarkCacheKey]);

    useEffect(() => {
        if (!reader || !currentNodeId) {
            setContent(null);
            setContentLoading(false);
            return;
        }
        const cacheKey = `${book.slug}:${currentNodeId}`;
        const nextNode = currentIndex >= 0 ? nodes[currentIndex + 1] : undefined;
        const cachedNode = nodeCache.get(cacheKey);
        if (cachedNode) {
            setContent(cachedNode);
            setContentLoading(false);
            if (nextNode) prefetchNode(book.slug, nextNode.id);
            return;
        }

        const controller = new AbortController();
        setContentLoading(true);
        fetch(getAppPath(`api/books/${encodeURIComponent(book.slug)}/reader/nodes/${currentNodeId}`), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then(async (response) => {
                if (!response.ok) throw new Error(`This section could not be loaded (${response.status}).`);
                return response.json() as Promise<{ data: ReaderContent }>;
            })
            .then(({ data }) => {
                nodeCache.set(cacheKey, data);
                setContent(data);
                if (nextNode) prefetchNode(book.slug, nextNode.id);
            })
            .catch((requestError: Error) => {
                if (requestError.name !== 'AbortError') {
                    setContent(null);
                    setProgressError(requestError.message);
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) setContentLoading(false);
            });
        return () => controller.abort();
    }, [book.slug, currentNodeId, reader]);

    useEffect(() => {
        if (
            activeHeadingId !== 'chapter-references'
            || !content
            || content.id !== activeChapterId
            || content.depth !== 1
        ) return;

        const frame = window.requestAnimationFrame(() => {
            document.getElementById('chapter-references')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        return () => window.cancelAnimationFrame(frame);
    }, [activeChapterId, activeHeadingId, content]);

    useEffect(() => {
        if (!auth.authenticated || !reader || !currentNodeId || !content || content.id !== currentNodeId) return;
        const maximumScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        const percent = maximumScroll === 0 ? 0 : Math.min(100, Math.round((scrollPosition / maximumScroll) * 100));
        const timer = window.setTimeout(() => {
            fetch(getAppPath(`api/books/${encodeURIComponent(book.slug)}/reader/progress`), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ node_id: currentNodeId, progress_percent: percent, scroll_position: scrollPosition }),
            }).then((response) => {
                if (response.status === 401 || response.status === 419) {
                    setProgressError('');
                    onSessionExpired();
                    return;
                }
                if (!response.ok) throw new Error(`Reading progress could not be saved (${response.status}).`);
                setProgressError('');
            }).catch((requestError: Error) => setProgressError(requestError.message));
        }, 900);
        return () => window.clearTimeout(timer);
    }, [auth.authenticated, book.slug, content, currentNodeId, reader, scrollPosition]);

    useEffect(() => {
        if (!content) return;
        const authors = content.citation_author.split(/\r?\n/).map((author) => author.trim()).filter(Boolean);
        const citationTitle = content.subtitle?.trim() ? `${content.title}: ${content.subtitle.trim()}` : content.title;
        const publisherIsniValue = publisherSettings.publisher_isni?.trim() ?? '';
        const publisherIsni = publisherIsniValue.replace(/\s+/g, '');
        const canonicalUrl = document.querySelector<HTMLLinkElement>('link[rel="canonical"]')?.href ?? window.location.href.split(/[?#]/)[0];
        const metadata: Array<[string, string]> = [
            ['citation_title', citationTitle],
            ['DC.Title', citationTitle],
            ['DC.Type', 'Chapter'],
            ...authors.map((author): [string, string] => ['citation_author', author]),
            ['citation_publication_date', content.citation_publication_date.replace(/-/g, '/')],
            ['citation_publisher', book.publisher_name || publisherSettings.publisher_name],
            ['citation_abstract_html_url', canonicalUrl],
        ];
        if (authors.length) metadata.push(['author', authors.join('; ')]);
        if (book.volume_number) metadata.push(['citation_volume', String(book.volume_number)]);
        if (book.issue_number) metadata.push(['citation_issue', String(book.issue_number)]);
        if (book.series_name?.trim()) metadata.push(['citation_series_title', book.series_name.trim()]);
        if (book.series_issn?.trim()) metadata.push(['citation_issn', book.series_issn.trim()]);
        if (book.publication_language?.trim()) metadata.push(['citation_language', book.publication_language.trim()]);
        if (content.page_start !== null) metadata.push(['citation_firstpage', String(content.page_start)]);
        if (content.page_end !== null) metadata.push(['citation_lastpage', String(content.page_end)]);
        if (publisherSettings.publisher_ringgold?.trim()) {
            metadata.push(['citation_publisher_ringgold', publisherSettings.publisher_ringgold.trim()]);
        }
        if (publisherIsni) {
            metadata.push(['citation_publisher_isni', publisherIsniValue]);
            metadata.push(['citation_publisher_isni_url', `https://isni.org/isni/${publisherIsni}`]);
        }
        if (content.citation_isbn) metadata.push(['citation_isbn', content.citation_isbn]);
        const doi = (content.citation_doi ?? '').replace(/^(?:https?:\/\/(?:dx\.)?doi\.org\/|doi:\s*)/i, '');
        const doiPrefix = (book.doi_prefix || publisherSettings.doi_prefix).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        if (new RegExp(`^${doiPrefix}/\\S+$`, 'i').test(doi)) metadata.push(['citation_doi', doi]);
        const rawPdfUrl = content.citation_pdf_url?.trim() ?? '';
        const safePdfUrl = /^https?:\/\//i.test(rawPdfUrl) || (rawPdfUrl.startsWith('/') && !rawPdfUrl.startsWith('//'))
            ? rawPdfUrl
            : '';
        const pdfUrl = safePdfUrl ? new URL(safePdfUrl, window.location.origin).toString() : '';
        if (pdfUrl) metadata.push(['citation_pdf_url', pdfUrl]);

        document.head.querySelectorAll('meta[data-rasa-citation]').forEach((meta) => meta.remove());
        metadata.forEach(([name, value]) => {
            const meta = document.createElement('meta');
            meta.name = name;
            meta.content = value;
            meta.dataset.rasaCitation = 'true';
            document.head.append(meta);
        });
        document.title = `${citationTitle} | ${titleWithSubtitle(book.title, book.subtitle)} | RASA Ebooks`;
    }, [book, content]);

    useEffect(() => {
        if (hasRestoredInitialPosition.current || !reader || !currentNodeId || !content) return;
        hasRestoredInitialPosition.current = true;
        if (reader.progress?.scroll_position && reader.progress.node_id === currentNodeId) {
            window.scrollTo({ top: reader.progress.scroll_position, behavior: 'auto' });
        }
    }, [content, currentNodeId, reader]);

    useEffect(() => {
        function trackScroll() {
            setScrollPosition(Math.round(window.scrollY));
        }
        window.addEventListener('scroll', trackScroll, { passive: true });
        return () => window.removeEventListener('scroll', trackScroll);
    }, []);

    function selectPreliminaryPages() {
        const path = getBookReadPath(book.slug);
        if (`${window.location.pathname}${window.location.search}` !== path) window.history.pushState({}, '', path);
        setActivePane('preliminary');
        setSearchResults([]);
        setProgressError('');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function selectNode(nodeId: number) {
        hasRestoredInitialPosition.current = true;
        const node = nodes.find((item) => item.id === nodeId);
        if (node) {
            const path = getChapterPath(book.slug, node.slug);
            if (`${window.location.pathname}${window.location.search}` !== path) window.history.pushState({}, '', path);
            const ancestors = reader ? findReaderAncestors(reader.nodes, nodeId) : null;
            if (ancestors) {
                setExpandedNodeIds((current) => Array.from(new Set([...current, ...ancestors, nodeId])));
            }
        }
        setActivePane('chapter');
        setCurrentNodeId(nodeId);
        setActiveHeadingId('');
        setSearchResults([]);
        setProgressError('');
        window.requestAnimationFrame(() => {
            const top = stageRef.current
                ? Math.max(0, stageRef.current.getBoundingClientRect().top + window.scrollY - 96)
                : 0;
            window.scrollTo({ top, behavior: 'smooth' });
        });
    }

    function selectHeading(headingId: string) {
        setActivePane('chapter');
        setActiveHeadingId(headingId);
        window.requestAnimationFrame(() => {
            document.getElementById(headingId)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    function selectChapterReferences(chapterId: number) {
        if (currentNodeId === chapterId) {
            selectHeading('chapter-references');
            return;
        }

        selectNode(chapterId);
        setActiveHeadingId('chapter-references');
    }

    async function searchReader(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (query.trim().length < 2) {
            setSearchResults([]);
            return;
        }
        try {
            const response = await fetch(getAppPath(`api/books/${encodeURIComponent(book.slug)}/reader/search?q=${encodeURIComponent(query.trim())}`), {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error(`Section search failed (${response.status}).`);
            const result = await response.json() as { data: ReaderSearchResult[] };
            setSearchResults(result.data);
        } catch (requestError) {
            setProgressError(requestError instanceof Error ? requestError.message : 'Section search failed.');
        }
    }

    async function toggleBookmark() {
        if (!currentNodeId) return;
        if (!auth.authenticated) {
            onRequireGoogle();
            return;
        }
        const isSaved = bookmarks.includes(currentNodeId);
        try {
            const response = await fetch(getAppPath(`api/books/${encodeURIComponent(book.slug)}/reader/bookmarks${isSaved ? `/${currentNodeId}` : ''}`), {
                method: isSaved ? 'DELETE' : 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: isSaved ? undefined : JSON.stringify({ node_id: currentNodeId }),
            });
            if (response.status === 401 || response.status === 419) {
                onSessionExpired();
                onRequireGoogle();
                return;
            }
            if (!response.ok) throw new Error(`Bookmark could not be saved (${response.status}).`);
            setBookmarks((current) => {
                const updated = isSaved ? current.filter((id) => id !== currentNodeId) : [...current, currentNodeId];
                bookmarksCache.set(bookmarkCacheKey, updated);
                return updated;
            });
        } catch (requestError) {
            setProgressError(requestError instanceof Error ? requestError.message : 'Bookmark could not be saved.');
        }
    }

    function toggleNodeExpansion(nodeId: number) {
        setExpandedNodeIds((current) => current.includes(nodeId)
            ? current.filter((id) => id !== nodeId)
            : [...current, nodeId]);
    }

    const renderContents = (items: ReaderNode[], level = 1) => (
        <ol className="reader-toc-list" data-outline-depth={level}>
            {items.map((node) => {
                const { prefix, text } = splitIndexedTitle(node.title, node.index_number, node.depth);
                const nodeLevel = Math.max(node.depth, 1);
                const prefixLabel = formatOutlinePrefixLabel(prefix, nodeLevel);
                const fontSize = `${Math.max(10, 13 - ((nodeLevel - 1) * 0.45))}px`;
                const fontWeight = nodeLevel === 1 ? 700 : nodeLevel <= 3 ? 600 : 500;
                return (
                    <li className={`reader-toc-item reader-toc-item--level-${nodeLevel}`} key={node.id}>
                        <div className="reader-toc-row">
                            <button
                                type="button"
                                className={`reader-toc-node reader-toc-node--level-${nodeLevel}${activePane === 'chapter' && node.id === currentNodeId ? ' active' : ''}`}
                                style={{ fontSize, fontWeight }}
                                title={prefixLabel ? `${prefixLabel} ${text}` : text}
                                aria-current={activePane === 'chapter' && node.id === currentNodeId ? 'page' : undefined}
                                onClick={() => {
                                    selectNode(node.id);
                                    if (node.children.length > 0) {
                                        const isExpanded = expandedNodeIds.includes(node.id);
                                        setExpandedNodeIds((current) => isExpanded
                                            ? current.filter((id) => id !== node.id)
                                            : Array.from(new Set([...current, node.id])));
                                    }
                                }}
                            >
                                {prefixLabel && <span className="reader-toc-num">{prefixLabel}</span>}
                                <span className="reader-toc-title">{text}</span>
                            </button>
                            {node.children.length > 0 && (
                                <button
                                    className="reader-toc-toggle"
                                    aria-label={`${expandedNodeIds.includes(node.id) ? 'Collapse' : 'Expand'} ${node.title}`}
                                    aria-expanded={expandedNodeIds.includes(node.id)}
                                    onClick={() => toggleNodeExpansion(node.id)}
                                >
                                    <ChevronRight size={14} aria-hidden="true" />
                                </button>
                            )}
                        </div>
                        {activePane === 'chapter'
                            && node.id === currentNodeId
                            && expandedNodeIds.includes(node.id)
                            && inlineHeadings.length > 0 && (
                            <ol className="reader-toc-inline-sublist" aria-label="Headings in this section">
                                {inlineHeadings.filter((heading) => heading.id !== 'chapter-references' && heading.id !== 'book-references').map((heading) => (
                                    <li className={`reader-inline-heading level-${heading.level}`} key={heading.id}>
                                        <button
                                            type="button"
                                            className={activeHeadingId === heading.id ? 'active' : undefined}
                                            title={heading.title}
                                            onClick={() => selectHeading(heading.id)}
                                        >
                                            {heading.title}
                                        </button>
                                    </li>
                                ))}
                            </ol>
                        )}
                        {node.children.length > 0 && expandedNodeIds.includes(node.id) && renderContents(node.children, level + 1)}
                        {activePane === 'chapter'
                            && node.id === activeChapterId
                            && expandedNodeIds.includes(node.id)
                            && node.has_references && (
                            <ol className="reader-toc-inline-sublist" aria-label="References">
                                <li className="reader-inline-heading level-2">
                                    <button
                                        type="button"
                                        className={activeHeadingId === 'chapter-references' ? 'active' : undefined}
                                        title="References"
                                        onClick={() => selectChapterReferences(node.id)}
                                    >
                                        References
                                    </button>
                                </li>
                            </ol>
                        )}
                        {activePane === 'chapter'
                            && node.id === currentNodeId
                            && expandedNodeIds.includes(node.id)
                            && inlineHeadings.some((heading) => heading.id === 'book-references') && (
                            <ol className="reader-toc-inline-sublist" aria-label="Book-level references">
                                {inlineHeadings.filter((heading) => heading.id === 'book-references').map((heading) => (
                                    <li className={`reader-inline-heading level-${heading.level}`} key={heading.id}>
                                        <button
                                            type="button"
                                            className={activeHeadingId === heading.id ? 'active' : undefined}
                                            title={heading.title}
                                            onClick={() => selectHeading(heading.id)}
                                        >
                                            {heading.title}
                                        </button>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </li>
                );
            })}
        </ol>
    );

    if (loading) return <main className="page-shell"><div className="status-message">Loading the published reader…</div></main>;
    if (error) return <main className="page-shell"><div className="reader-panel"><button className="link-button" onClick={onBack}><ArrowLeft size={15} /> Back to title details</button><div className="empty-state" role="alert">{error}</div></div></main>;

    return (
        <main className="page-shell">
            <section className="hierarchical-reader">
                {progressError && <p className="error-message" role="alert">{progressError}</p>}
                {!nodes.length && !(reader?.book.preliminary_pages?.length) ? (
                    <div className="empty-state">No chapter content is available for this title yet.</div>
                ) : (
                    <div className={`reader-workspace${panelHidden ? ' panel-hidden' : ''}`}>
                        <aside className="reader-book-meta-sidebar" aria-label="Book details">
                            <button type="button" className="reader-meta-back" onClick={onBack}>
                                <ArrowLeft size={14} aria-hidden="true" />
                                <span>Book details</span>
                            </button>
                            <div className="reader-meta-cover">
                                <BookCover book={book} />
                            </div>
                            <div className="reader-meta-divider" aria-hidden="true" />
                            <div>
                                <p className="reader-meta-title">{displayBookTitle}</p>
                                {displayBookSubtitle && <p className="reader-meta-subtitle" style={displayBookSubtitleColor ? { color: displayBookSubtitleColor } : undefined}>{displayBookSubtitle}</p>}
                            </div>
                            <dl className="reader-meta-list">
                                <div className="reader-meta-row">
                                    <dt><strong>Date:</strong></dt>
                                    <dd style={{ margin: 0 }}>{displayPubDate}</dd>
                                </div>
                                {bookLastPage > 0 && (
                                    <div className="reader-meta-row">
                                        <dt><strong>Pages:</strong></dt>
                                        <dd style={{ margin: 0 }}>1–{bookLastPage}</dd>
                                    </div>
                                )}
                                {readerEdition != null && (
                                    <div className="reader-meta-row">
                                        <dt><strong>Edition:</strong></dt>
                                        <dd style={{ margin: 0 }}>{readerEdition}</dd>
                                    </div>
                                )}
                                {metaBook?.volume_number != null && (
                                    <div className="reader-meta-row">
                                        <dt><strong>Volume:</strong></dt>
                                        <dd style={{ margin: 0 }}>{metaBook.volume_number}</dd>
                                    </div>
                                )}
                                {displayIsbn && (
                                    <div className="reader-meta-row">
                                        <dt><strong>ISBN:</strong></dt>
                                        <dd style={{ margin: 0 }}>{displayIsbn}</dd>
                                    </div>
                                )}
                                {displayDoi && (
                                    <div className="reader-meta-row">
                                        <dt><strong>DOI:</strong></dt>
                                        <dd style={{ margin: 0 }}>
                                            {displayDoiUrl ? <a href={displayDoiUrl} target="_blank" rel="noreferrer">{displayDoi}</a> : displayDoi}
                                        </dd>
                                    </div>
                                )}
                                <div className="reader-meta-row">
                                    <dt><strong>License:</strong></dt>
                                    <dd style={{ margin: 0 }}>{displayLicense}</dd>
                                </div>
                            </dl>
                            <div className="reader-meta-publisher">
                                <span>Published by</span>
                                <div className="reader-meta-publisher-brand">
                                    <picture>
                                        <source srcSet={logoWebp} type="image/webp" />
                                        <img src={logoFallback} alt="" width={28} height={28} loading="lazy" decoding="async" />
                                    </picture>
                                    <span>{displayPublisherName}</span>
                                </div>
                            </div>
                        </aside>

                        <div className="reader-stage-pane" ref={stageRef}>
                            {activePane === 'preliminary' && reader?.book.preliminary_pages?.length ? (
                                <PreliminaryPageViewer
                                    pages={reader.book.preliminary_pages}
                                    bookTitle={displayBookTitle}
                                    authorLink={book.slug === 'sample-edited-volume-foundations-of-digital-research' ? {
                                        name: 'Gouri Shankar Sharma',
                                        institution: 'GNIOT Institute of Management Studies (GIMS), Greater Noida, Uttar Pradesh, India',
                                        orcid: '0000-0002-7892-0013',
                                    } : undefined}
                                />
                            ) : (
                                <article className="reader-main">
                                    {content ? (
                                        <>
                                            <div className="reader-section-toolbar">
                                                <div className="reader-kicker-group">
                                                    <span className="reader-kicker-label">
                                                        {outlineLevel === 1
                                                            ? `Chapter${content.chapter_number ? ` ${content.chapter_number}` : ''}`
                                                            : `Section ${indexedContentTitle.prefix || ''}`}
                                                    </span>
                                                </div>
                                                <div className="reader-toolbar-right">
                                                    <span>{currentIndex + 1} of {nodes.length}</span>
                                                    {contentLoading && <span role="status">Loading…</span>}
                                                </div>
                                            </div>
                                            <HeadingTag
                                                className={`reader-node-heading reader-node-heading--level-${outlineLevel}`}
                                                style={headingStyle}
                                                role={outlineLevel > 6 ? 'heading' : undefined}
                                                aria-level={outlineLevel > 6 ? outlineLevel : undefined}
                                            >{headingText}</HeadingTag>
                                            {content.subtitle && <h3 className="reader-node-subtitle">{content.subtitle}</h3>}
                                            {outlineLevel === 1 && (
                                                <ReaderInlineAuthors
                                                    key={content.id}
                                                    contributors={content.authors}
                                                    fallback={content.citation_author}
                                                    onOpenAuthor={onOpenAuthor}
                                                    showEmails
                                                    afterEmails={(
                                                        <section className="reader-chapter-metadata" aria-label="Chapter publication details">
                                                            <h3>Chapter details</h3>
                                                            <dl>
                                                                {content.citation_publication_date && (
                                                                    <div>
                                                                        <dt>Date</dt>
                                                                        <dd>{content.citation_publication_date}</dd>
                                                                    </div>
                                                                )}
                                                                {chapterPageRange && (
                                                                    <div>
                                                                        <dt>Pages</dt>
                                                                        <dd>{chapterPageRange}</dd>
                                                                    </div>
                                                                )}
                                                                {readerEdition != null && (
                                                                    <div>
                                                                        <dt>Edition</dt>
                                                                        <dd>{readerEdition}</dd>
                                                                    </div>
                                                                )}
                                                                {metaBook?.volume_number != null && (
                                                                    <div>
                                                                        <dt>Volume</dt>
                                                                        <dd>{metaBook.volume_number}</dd>
                                                                    </div>
                                                                )}
                                                                {chapterIsbn && (
                                                                    <div>
                                                                        <dt>ISBN</dt>
                                                                        <dd>{chapterIsbn}</dd>
                                                                    </div>
                                                                )}
                                                                {displayDoi && (
                                                                    <div>
                                                                        <dt>DOI</dt>
                                                                        <dd>
                                                                            {displayDoiUrl
                                                                                ? <a href={displayDoiUrl} target="_blank" rel="noreferrer">{displayDoi}</a>
                                                                                : displayDoi}
                                                                        </dd>
                                                                    </div>
                                                                )}
                                                                {displayLicense && (
                                                                    <div>
                                                                        <dt>License</dt>
                                                                        <dd>{displayLicense}</dd>
                                                                    </div>
                                                                )}
                                                            </dl>
                                                        </section>
                                                    )}
                                                />
                                            )}
                                            <div className="reader-academic-actions">
                                                {content.citation_pdf_url && (
                                                    <a className="reader-action-pill reader-action-pill--primary" href={getAppPath(content.citation_pdf_url)}>
                                                        <Download size={14} aria-hidden="true" />
                                                        <span>Download PDF</span>
                                                    </a>
                                                )}
                                                {content.chapter_document_url && (
                                                    <a className="reader-action-pill" href={getAppPath(content.chapter_document_url)}>
                                                        <Download size={14} aria-hidden="true" />
                                                        <span>Download Word</span>
                                                    </a>
                                                )}
                                                <button
                                                    type="button"
                                                    className="reader-action-pill"
                                                    aria-expanded={citeOpen}
                                                    onClick={() => setCiteOpen((open) => !open)}
                                                >
                                                    <Quote size={14} aria-hidden="true" />
                                                    <span>Cite</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    className="reader-action-pill"
                                                    onClick={handleShareChapter}
                                                >
                                                    <Share2 size={14} aria-hidden="true" />
                                                    <span>{shareCopied ? 'Link copied' : 'Share'}</span>
                                                </button>
                                            </div>
                                            {citeOpen && (
                                                <div className="reader-cite-box">
                                                    <div className="reader-cite-head">
                                                        <strong style={{ fontSize: 13 }}>Cite this publication</strong>
                                                        <select
                                                            aria-label="Citation style"
                                                            value={citationStyle}
                                                            onChange={(event) => setCitationStyle(event.target.value)}
                                                        >
                                                            {citationStylesList.map((style) => <option key={style} value={style}>{style}</option>)}
                                                        </select>
                                                    </div>
                                                    <p className="reader-cite-text">{formatBookCitation(book, citationStyle)}</p>
                                                    <CitationExportLinks book={book} />
                                                </div>
                                            )}
                                            {outlineLevel === 1 && content.abstract && (
                                                <section id="chapter-abstract" className="reader-abstract-section">
                                                    <h3>Abstract</h3>
                                                    <div className="reader-content" dangerouslySetInnerHTML={{ __html: content.abstract }} />
                                                    {currentIndex >= 0 && currentIndex < nodes.length - 1 && (
                                                        <nav className="reader-abstract-pagination" aria-label="Continue reading">
                                                            <button type="button" className="button-primary" onClick={() => selectNode(nodes[currentIndex + 1].id)}>
                                                                Next section <ArrowRight size={14} />
                                                            </button>
                                                        </nav>
                                                    )}
                                                </section>
                                            )}
                                            {outlineLevel === 1 && !!content.keywords.length && (
                                                <div className="reader-keywords-row">
                                                    <strong>Keywords:</strong>
                                                    {content.keywords.map((kw) => (
                                                        <span className="reader-keyword-chip" key={kw}>{kw}</span>
                                                    ))}
                                                </div>
                                            )}
                                            <div className={`reader-content reader-content--outline-level-${outlineLevel}`} dangerouslySetInnerHTML={{ __html: chapterBodyHtml }} />
                                            {formattedChapterReferencesHtml && (
                                                <section id="chapter-references" className="reader-references reader-references--apa7">
                                                    <h2>References</h2>
                                                    <div className="reader-content" dangerouslySetInnerHTML={{ __html: formattedChapterReferencesHtml }} />
                                                </section>
                                            )}
                                            {currentIndex === nodes.length - 1 && formattedBookReferencesHtml && (
                                                <section id="book-references" className="reader-references reader-references--apa7">
                                                    <h2>Book-level References</h2>
                                                    <div className="reader-content" dangerouslySetInnerHTML={{ __html: formattedBookReferencesHtml }} />
                                                </section>
                                            )}
                                            <nav className="reader-pagination" aria-label="Reader sections">
                                                <button className="button-outline" disabled={currentIndex <= 0} onClick={() => selectNode(nodes[currentIndex - 1].id)}><ArrowLeft size={14} /> Previous</button>
                                                <button className="button-primary" disabled={currentIndex < 0 || currentIndex >= nodes.length - 1} onClick={() => selectNode(nodes[currentIndex + 1].id)}>Next section <ArrowRight size={14} /></button>
                                            </nav>
                                        </>
                                    ) : <div className="status-message">Loading section…</div>}
                                </article>
                            )}
                        </div>

                        {!panelHidden ? (
                            <div className="reader-sidebar-shell">
                                <aside className="reader-contents" aria-label="Book outline and contents">
                                    <div className="reader-contents-heading">
                                        <h2>Contents</h2>
                                        <button
                                            type="button"
                                            className="reader-toc-menu-btn"
                                            onClick={() => setPanelHidden(true)}
                                            aria-label="Hide table of contents"
                                            title="Hide table of contents"
                                        >
                                            <X size={16} aria-hidden="true" />
                                        </button>
                                    </div>
                                    <form onSubmit={searchReader} className="reader-search">
                                        <input aria-label="Search book sections" value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Find in this book" />
                                        <button type="submit" aria-label="Search sections"><Search size={16} /></button>
                                    </form>
                                    {searchResults.length > 0 ? (
                                        <ol className="reader-toc-list reader-search-results">
                                            {searchResults.map((node) => {
                                                const { prefix, text } = splitIndexedTitle(node.title, node.index_number, node.depth);
                                                const nodeLevel = Math.max(node.depth, 1);
                                                const prefixLabel = formatOutlinePrefixLabel(prefix, nodeLevel);
                                                const fontSize = `${Math.max(10, 13 - ((nodeLevel - 1) * 0.45))}px`;
                                                return (
                                                    <li className={`reader-toc-item--level-${nodeLevel}`} key={node.id} style={{ paddingLeft: `${Math.min((nodeLevel - 1) * 12, 48)}px` }}>
                                                        <button
                                                            className={`reader-toc-node--level-${nodeLevel}`}
                                                            style={{ fontSize }}
                                                            title={prefixLabel ? `${prefixLabel} ${text}` : text}
                                                            onClick={() => selectNode(node.id)}
                                                        >
                                                            {prefixLabel && <span className="reader-toc-num">{prefixLabel}</span>}
                                                            <span className="reader-toc-title">{text}</span>
                                                        </button>
                                                    </li>
                                                );
                                            })}
                                        </ol>
                                    ) : (
                                        <>
                                            {!!reader?.book.preliminary_pages?.length && (
                                                <ol className="reader-toc-list" style={{ marginBottom: 4 }}>
                                                    <li>
                                                        <div className="reader-toc-row">
                                                            <button
                                                                className={`reader-toc-node${activePane === 'preliminary' ? ' active' : ''}`}
                                                                aria-current={activePane === 'preliminary' ? 'page' : undefined}
                                                                onClick={selectPreliminaryPages}
                                                            >
                                                                Preliminary Pages
                                                            </button>
                                                        </div>
                                                    </li>
                                                </ol>
                                            )}
                                            {renderContents(reader?.nodes ?? [])}
                                        </>
                                    )}
                                </aside>
                            </div>
                        ) : (
                            <button
                                type="button"
                                className="reader-show-panel-btn"
                                onClick={() => setPanelHidden(false)}
                                aria-label="Show table of contents"
                                title="Show table of contents"
                            >
                                <Menu size={17} aria-hidden="true" />
                                <span>Contents</span>
                            </button>
                        )}
                    </div>
                )}
            </section>
        </main>
    );
}

function AboutPage({ onBrowse, settings }: { onBrowse: () => void; settings: PublisherSettings }) {
    return (
        <>
            <header className="about-banner">
                <div className="about-banner-inner">
                    <div className="eyebrow">RASA Ebooks publishing</div>
                    <h1>About RASA Ebooks</h1>
                </div>
            </header>
            <main className="about-panel">
                <section className="about-intro">
                    <h2>Who We Are</h2>
                    <p><a href={settings.ebook_portal} target="_blank" rel="noopener noreferrer"><strong>{settings.imprint_name}</strong></a> is the academic book publishing imprint of <a href={settings.publisher_website} target="_blank" rel="noopener noreferrer"><strong>{settings.publisher_name}</strong></a>. Designed to advance global scholarly communication, this portal provides an international, peer-reviewed digital publishing platform for high-impact academic books across all disciplines.</p>
                </section>
                <section className="bjiks-content-block bjiks-profile-block about-publisher-profile">
                    <h3>About RASA Ebooks</h3>
                    <dl className="bjiks-profile-list">
                        <div className="bjiks-profile-row">
                            <dt>Publisher</dt>
                            <dd>{settings.publisher_name.toUpperCase()}</dd>
                        </div>
                        <div className="bjiks-profile-row">
                            <dt>Imprint</dt>
                            <dd>{settings.imprint_name}</dd>
                        </div>
                        <div className="bjiks-profile-row">
                            <dt>Access &amp; License</dt>
                            <dd>Open Access · {settings.default_license}</dd>
                        </div>
                        <div className="bjiks-profile-row">
                            <dt>Publication Types</dt>
                            <dd>Authored Books, Monographs &amp; Edited Volumes</dd>
                        </div>
                        <div className="bjiks-profile-row">
                            <dt>Available Formats</dt>
                            <dd>Interactive Online Reader, PDF &amp; EPUB</dd>
                        </div>
                        <div className="bjiks-profile-row">
                            <dt>Corporate Identity Number (CIN)</dt>
                            <dd>U85500TS2026PTC214657</dd>
                        </div>
                        <div className="bjiks-profile-row">
                            <dt>Registered Office Address</dt>
                            <dd>H. No.: 12-1-503/38, Laxminagar, Lalapet, Secunderabad, Hyderabad, Telangana, India. PIN code: 500017.</dd>
                        </div>
                        <div className="bjiks-profile-row">
                            <dt>Publisher Support Email</dt>
                            <dd><a href="mailto:editor.ebooks@rasaedu.org">editor.ebooks@rasaedu.org</a></dd>
                        </div>
                    </dl>
                    <h4>Continuous Book Publishing</h4>
                    <p className="bjiks-profile-note">
                        Authors and academic editors are invited to submit monograph and edited volume proposals year-round.{' '}
                        <a href={getProposalPath()}>Submit a book proposal →</a>
                    </p>
                </section>
                <section className="about-mission">
                    <h2>Our 100% Open Access Mission</h2>
                    <p>We believe academic knowledge belongs to the world. Every ebook and chapter published on RASA Ebooks is <strong>100% Open Access</strong>—completely free for readers, researchers, students, and institutions worldwide to read online, download in PDF format, and share under Creative Commons licensing without paywalls or registration barriers.</p>
                </section>
                <section className="about-detail-card">
                    <h2>Types of Publications</h2>
                    <p>We publish a wide range of peer-reviewed scholarly works, including:</p>
                    <ul>
                        <li>Academic monographs and research books</li>
                        <li>Edited volumes and scholarly collections</li>
                        <li>Book chapters across disciplines</li>
                    </ul>
                </section>
                <section className="about-detail-card">
                    <h2>Peer Review &amp; Crossref DOI Standards</h2>
                    <p>Submissions are peer-reviewed to support the quality and scholarly integrity of published work. Published books and chapters are assigned Crossref DOIs, giving each work a persistent identifier that supports reliable citation and discovery.</p>
                </section>
                <button className="button-primary about-explore-button" onClick={onBrowse}>Explore the collection <ArrowRight size={15} /></button>
            </main>
        </>
    );
}

function FaqPage({ settings }: { settings: PublisherSettings }) {
    const [openQuestion, setOpenQuestion] = useState<string | null>(null);
    const groups: { id: string; title: string; questions: { id: string; question: string; answer: React.ReactNode }[] }[] = [
        {
            id: 'readers',
            title: 'For Readers & Libraries',
            questions: [
                {
                    id: 'free-access',
                    question: 'Are all Ebooks on RASA Ebooks completely free to read and download?',
                    answer: <p>Yes. RASA Ebooks titles are 100% Open Access and free to read online and download. There are no paywalls or registration barriers.</p>,
                },
                {
                    id: 'sharing-and-use',
                    question: 'Can I share, cite, or use RASA Ebooks content for teaching and research?',
                    answer: <p>Yes. You may cite and use content for teaching and research, and share it according to the Creative Commons license listed on that specific book or chapter. Include proper attribution and follow any conditions in the license.</p>,
                },
                {
                    id: 'citation',
                    question: 'How do I cite a book or a single chapter from an edited volume?',
                    answer: (
                        <>
                            <p>Use the publication details shown on the book or chapter record and follow your required citation style. For a chapter, include its author, year, chapter title, editor(s), book title, page range if available, publisher, and the chapter DOI if one is assigned.</p>
                            <p className="faq-citation-example">Chapter Author. (Year). Chapter title. In Editor Name (Ed.), <em>Book title</em> (pp. xx–xx). {settings.imprint_name}. DOI</p>
                            <p>Use the DOI displayed in the record; do not assume every chapter has its own DOI.</p>
                        </>
                    ),
                },
            ],
        },
        {
            id: 'authors',
            title: 'For Authors & Editors',
            questions: [
                {
                    id: 'publication-types',
                    question: 'What types of Ebooks does RASA Ebooks publish?',
                    answer: <p>RASA Ebooks considers authored Ebooks, scholarly monographs, textbooks, edited volumes, and reference works across academic disciplines. All proposals undergo editorial screening and peer review.</p>,
                },
                {
                    id: 'chapter-dois',
                    question: 'Do you assign DOIs to individual chapters in an edited book?',
                    answer: <p>Chapter DOIs are assigned where applicable; not every chapter is guaranteed its own DOI. Check the published book or chapter record for its DOI.</p>,
                },
                {
                    id: 'review-timeline',
                    question: 'How long does the peer-review and publication process take?',
                    answer: <p>Authors receive an initial editorial response within 2–3 weeks. Peer review, revisions, and publication take longer and vary by proposal.</p>,
                },
                {
                    id: 'copyright',
                    question: 'Who retains the copyright of the published book?',
                    answer: <p>Copyright and reuse rights are defined by the signed publishing agreement and the license shown on each title. Please refer to those terms for the specific book.</p>,
                },
            ],
        },
    ];

    return (
        <main className="faq-page">
            <header className="faq-banner">
                <div className="faq-banner-inner">
                    <div className="eyebrow">Help &amp; information</div>
                    <h1>Frequently Asked Questions (FAQs)</h1>
                    <p>Answers for readers, libraries, authors, and editors.</p>
                </div>
            </header>
            <div className="faq-groups">
                {groups.map((group) => (
                    <section className="faq-group" key={group.id} aria-labelledby={`faq-group-${group.id}`}>
                        <h2 id={`faq-group-${group.id}`}>{group.title}</h2>
                        <div className="faq-accordion">
                            {group.questions.map((item) => {
                                const isOpen = openQuestion === item.id;
                                const panelId = `faq-answer-${item.id}`;
                                return (
                                    <article className={`faq-item ${isOpen ? 'faq-item-open' : ''}`} key={item.id}>
                                        <h3>
                                            <button id={`faq-question-${item.id}`} type="button" aria-expanded={isOpen} aria-controls={panelId} onClick={() => setOpenQuestion(isOpen ? null : item.id)}>
                                                <span>{item.question}</span><ChevronRight size={17} aria-hidden="true" />
                                            </button>
                                        </h3>
                                        <div className="faq-answer" id={panelId} role="region" aria-labelledby={`faq-question-${item.id}`} hidden={!isOpen}>
                                            {item.answer}
                                        </div>
                                    </article>
                                );
                            })}
                        </div>
                    </section>
                ))}
            </div>
        </main>
    );
}

function ContactPage() {
    const [submitting, setSubmitting] = useState(false);
    const [submissionMessage, setSubmissionMessage] = useState('');
    const [submissionSucceeded, setSubmissionSucceeded] = useState(false);
    const [errors, setErrors] = useState<Record<string, string[]>>({});

    async function submitInquiry(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = event.currentTarget;
        const formData = new FormData(form);
        const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
        setSubmitting(true);
        setSubmissionMessage('');
        setSubmissionSucceeded(false);
        setErrors({});

        try {
            const response = await fetch(`${getAppBasePath()}/contact`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                },
                body: formData,
            });
            const result = await response.json() as { message?: string; errors?: Record<string, string[]> };
            if (!response.ok) {
                setErrors(result.errors ?? {});
                setSubmissionMessage(result.message ?? 'Please check the form and try again.');
                return;
            }

            setSubmissionSucceeded(true);
            setSubmissionMessage(result.message ?? 'Your inquiry has been sent.');
            form.reset();
        } catch {
            setSubmissionMessage('We could not send your inquiry. Please check your connection or email support@rasaedu.org directly.');
        } finally {
            setSubmitting(false);
        }
    }

    function fieldError(field: string) {
        return errors[field]?.[0] ? <span className="contact-field-error">{errors[field][0]}</span> : null;
    }

    return (
        <main className="contact-page">
            <header className="contact-banner">
                <div className="contact-banner-inner">
                    <div className="eyebrow">RASA Ebooks Editorial Office</div>
                    <h1>Contact RASA Ebooks</h1>
                    <p>Questions about our books, publishing, or services? Reach us through the official channels below.</p>
                </div>
            </header>
            <section className="contact-columns" aria-label="Contact details and inquiry form">
                <div className="contact-details">
                    <div className="eyebrow">Official contact channels</div>
                    <h2>We’re here to help</h2>
                    <p className="contact-intro">Choose the contact channel that best fits your inquiry.</p>
                    <a className="contact-channel" href="mailto:support@rasaedu.org">
                        <span className="contact-channel-icon"><Mail size={20} /></span>
                        <span><strong>General support</strong><small>support@rasaedu.org</small></span>
                    </a>
                    <a className="contact-channel" href="mailto:editor.ebooks@rasaedu.org">
                        <span className="contact-channel-icon"><BookOpen size={20} /></span>
                        <span><strong>Editorial office</strong><small>editor.ebooks@rasaedu.org</small></span>
                    </a>
                    <a className="contact-channel" href="tel:+919876543210">
                        <span className="contact-channel-icon"><Phone size={20} /></span>
                        <span><strong>Phone</strong><small>+91 98765 43210</small></span>
                    </a>
                    <div className="contact-channel">
                        <span className="contact-channel-icon"><MapPin size={20} /></span>
                        <span><strong>Location</strong><small>Hyderabad, Telangana, India</small></span>
                    </div>
                </div>
                <div className="contact-form-column">
                    <div className="eyebrow">Quick inquiry</div>
                    <form className="contact-form" onSubmit={submitInquiry}>
                        <h2>Send us a message</h2>
                        {submissionMessage && <div className={submissionSucceeded ? 'contact-success' : 'contact-error'} role={submissionSucceeded ? 'status' : 'alert'}>{submissionMessage}</div>}
                        <label className="contact-field">
                            Full name *
                            <input name="name" type="text" maxLength={160} required autoComplete="name" aria-invalid={Boolean(errors.name)} />
                            {fieldError('name')}
                        </label>
                        <label className="contact-field">
                            Email address *
                            <input name="email" type="email" maxLength={255} required autoComplete="email" aria-invalid={Boolean(errors.email)} />
                            {fieldError('email')}
                        </label>
                        <label className="contact-field">
                            Subject *
                            <input name="subject" type="text" maxLength={200} required aria-invalid={Boolean(errors.subject)} />
                            {fieldError('subject')}
                        </label>
                        <label className="contact-field">
                            Message *
                            <textarea name="message" rows={6} maxLength={5000} required aria-invalid={Boolean(errors.message)} />
                            {fieldError('message')}
                        </label>
                        <button className="button-primary contact-submit" type="submit" disabled={submitting}>
                            {submitting ? 'Sending message…' : 'Send Inquiry'} <ArrowRight size={15} />
                        </button>
                    </form>
                </div>
            </section>
        </main>
    );
}

function PoliciesPage({ section, settings }: { section: 'terms' | 'privacy' | ''; settings: PublisherSettings }) {
    useLayoutEffect(() => {
        const target = section || getPolicySectionFromLocation();
        if (target) document.getElementById(`policy-${target}`)?.scrollIntoView({ block: 'start' });
    }, [section]);

    return (
        <main className="policies-page">
            <header className="policies-banner">
                <div className="policies-banner-inner">
                    <div className="eyebrow">RASA Ebooks</div>
                    <h1>Policies</h1>
                    <p>Terms &amp; Conditions and Privacy Policy</p>
                </div>
            </header>
            <div className="policies-content">
                <section className="policy-section" id="policy-terms">
                    <h2>Terms and Conditions</h2>
                    <article>
                        <h3>1. Acceptance of Terms</h3>
                        <p>By accessing and using {settings.ebook_portal}, operated by <strong>{settings.publisher_name}</strong>, you agree to abide by these Terms and Conditions.</p>
                    </article>
                    <article>
                        <h3>2. Open Access &amp; Intellectual Property Rights</h3>
                        <p>All Ebooks, individual chapters, abstracts, and metadata hosted on {settings.imprint_name} are protected by copyright. Users may download, read, print, and share content only as permitted by the license displayed on each title, with attribution to the author(s), publisher, and DOI prefix {settings.doi_prefix}.</p>
                    </article>
                    <article>
                        <h3>3. Prohibited Activities</h3>
                        <p>Automated scraping, bulk harvesting of PDFs, unauthorized commercial resale of RASA Ebooks content, or misrepresentation of authorship is strictly prohibited.</p>
                    </article>
                    <article>
                        <h3>4. Academic Disclaimer</h3>
                        <p>All manuscripts undergo peer review; however, the data, interpretations, and opinions expressed in individual books and chapters belong solely to the respective authors and editors and do not necessarily reflect the official views of {settings.publisher_name}.</p>
                    </article>
                </section>
                <section className="policy-section" id="policy-privacy">
                    <h2>Privacy Policy</h2>
                    <article>
                        <h3>1. Commitment to Privacy</h3>
                        <p>{settings.publisher_name} respects the privacy of all readers, authors, editors, and peer reviewers visiting {settings.ebook_portal}.</p>
                    </article>
                    <article>
                        <h3>2. Information We Collect</h3>
                        <p>Readers can browse and download Ebooks without providing any personal information. Personal data (such as names, institutional affiliations, email addresses, phone numbers, and ORCID iDs) is collected only when voluntarily submitted through our Online Book Proposal Submission Form, email submissions, peer-review workflows, or contact forms.</p>
                    </article>
                    <article>
                        <h3>3. Use of Information</h3>
                        <p>Collected information is used exclusively for editorial assessment, double-blind peer review, Crossref DOI registration ({settings.doi_prefix}), scholarly indexing, and responding to user support requests.</p>
                    </article>
                    <article>
                        <h3>4. Data Security &amp; Third-Party Sharing</h3>
                        <p>We never sell, rent, or trade personal data to marketing third parties. Published author names, affiliations, and ORCID iDs form part of the permanent public academic record and are shared with scholarly indexing databases (such as Crossref and Google Scholar) solely for academic discoverability.</p>
                    </article>
                </section>
            </div>
        </main>
    );
}

function ProposalPage({ onBrowse }: { onBrowse: () => void }) {
    const [submitting, setSubmitting] = useState(false);
    const [submissionMessage, setSubmissionMessage] = useState('');
    const [submissionSucceeded, setSubmissionSucceeded] = useState(false);
    const [errors, setErrors] = useState<Record<string, string[]>>({});

    async function submitProposal(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = event.currentTarget;
        const formData = new FormData(form);
        const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
        setSubmitting(true);
        setSubmissionMessage('');
        setSubmissionSucceeded(false);
        setErrors({});

        try {
            const response = await fetch(`${getAppBasePath()}/submit-proposal`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                },
                body: formData,
            });
            const result = await response.json() as { message?: string; errors?: Record<string, string[]> };
            if (!response.ok) {
                setErrors(result.errors ?? {});
                setSubmissionMessage(result.message ?? 'Please check the form and try again.');
                return;
            }

            setSubmissionSucceeded(true);
            setSubmissionMessage(result.message ?? 'Your proposal was submitted.');
            form.reset();
        } catch {
            setSubmissionMessage('We could not submit your proposal. Please check your connection and try again, or use the direct email option.');
        } finally {
            setSubmitting(false);
        }
    }

    function fieldError(field: string) {
        return errors[field]?.[0] ? <span className="proposal-field-error">{errors[field][0]}</span> : null;
    }

    return (
        <main className="proposal-page">
            <header className="proposal-banner">
                <div className="proposal-banner-inner">
                    <div className="eyebrow">RASA Ebooks Editorial Office</div>
                    <h1>Submit a Book Proposal</h1>
                    <p>We invite authors, researchers, and academic editors to submit proposals for authored monographs, textbooks, and edited volumes. All proposals undergo rigorous editorial screening and peer review.</p>
                </div>
            </header>
            <section className="proposal-guidelines" aria-labelledby="proposal-guidelines-title">
                <h2 id="proposal-guidelines-title">Proposal Guidelines</h2>
                <p>Before submitting, please prepare a single Word (.doc/.docx) or .pdf proposal document containing:</p>
                <ol>
                    <li><strong>Proposed Book Title &amp; Subtitle</strong></li>
                    <li><strong>Book Category:</strong> Authored Book / Monograph / Edited Volume / Reference Book</li>
                    <li><strong>Author(s) or Editor(s) Information:</strong> Full names, designations, institutional affiliations, email addresses, ORCID iDs, and short biographies (150 words each).</li>
                    <li><strong>Book Overview &amp; Scope (500–800 words):</strong> Objectives, academic significance, and key themes.</li>
                    <li><strong>Tentative Table of Contents:</strong> Proposed chapters with 100-word chapter abstracts and contributors for edited volumes.</li>
                    <li><strong>Target Readership:</strong> Primary academic audience, such as researchers, postgraduate students, policymakers, or professionals.</li>
                    <li><strong>Estimated Manuscript Completion Date.</strong></li>
                </ol>
            </section>
            <section className="proposal-options" aria-label="Proposal submission options">
                <div className="proposal-form-column">
                    <div className="proposal-option-label">Option A · Online Submission Portal</div>
                    <form className="proposal-form" onSubmit={submitProposal} encType="multipart/form-data">
                        <h2>Online Book Proposal Submission Form</h2>
                        {submissionMessage && <div className={submissionSucceeded ? 'proposal-success' : 'proposal-error'} role={submissionSucceeded ? 'status' : 'alert'}>{submissionMessage}</div>}
                        <div className="proposal-form-grid">
                            <label className="proposal-field">
                                Contact author full name *
                                <input name="author_name" type="text" maxLength={160} required autoComplete="name" aria-invalid={Boolean(errors.author_name)} />
                                {fieldError('author_name')}
                            </label>
                            <label className="proposal-field">
                                Contact email *
                                <input name="author_email" type="email" maxLength={255} required autoComplete="email" aria-invalid={Boolean(errors.author_email)} />
                                {fieldError('author_email')}
                            </label>
                            <label className="proposal-field">
                                Proposed book title *
                                <input name="book_title" type="text" maxLength={255} required aria-invalid={Boolean(errors.book_title)} />
                                {fieldError('book_title')}
                            </label>
                            <label className="proposal-field">
                                Subtitle
                                <input name="book_subtitle" type="text" maxLength={255} />
                                {fieldError('book_subtitle')}
                            </label>
                            <label className="proposal-field proposal-field-full">
                                Book category *
                                <select name="book_category" required defaultValue="" aria-invalid={Boolean(errors.book_category)}>
                                    <option value="" disabled>Select a category</option>
                                    <option>Authored Book</option>
                                    <option>Monograph</option>
                                    <option>Edited Volume</option>
                                    <option>Reference Book</option>
                                </select>
                                {fieldError('book_category')}
                            </label>
                            <label className="proposal-field proposal-field-full">
                                Author(s) or editor(s) information *
                                <textarea name="author_editor_information" rows={5} maxLength={10000} placeholder="Include full names, designations, affiliations, email addresses, ORCID iDs, and a short biography (150 words each)." required aria-invalid={Boolean(errors.author_editor_information)} />
                                {fieldError('author_editor_information')}
                            </label>
                            <label className="proposal-field proposal-field-full">
                                Book overview &amp; scope (500–800 words) *
                                <textarea name="overview_scope" rows={8} maxLength={12000} placeholder="Describe the objectives, academic significance, and key themes." required aria-invalid={Boolean(errors.overview_scope)} />
                                {fieldError('overview_scope')}
                            </label>
                            <label className="proposal-field proposal-field-full">
                                Tentative table of contents and chapter abstracts *
                                <textarea name="table_of_contents" rows={7} maxLength={30000} placeholder="List proposed chapters with 100-word abstracts. Include contributors for edited volumes." required aria-invalid={Boolean(errors.table_of_contents)} />
                                {fieldError('table_of_contents')}
                            </label>
                            <label className="proposal-field proposal-field-full">
                                Target readership *
                                <textarea name="target_readership" rows={3} maxLength={2000} placeholder="For example: researchers, postgraduate students, policymakers, or professionals." required aria-invalid={Boolean(errors.target_readership)} />
                                {fieldError('target_readership')}
                            </label>
                            <label className="proposal-field">
                                Estimated manuscript completion date *
                                <input name="completion_date" type="date" required aria-invalid={Boolean(errors.completion_date)} />
                                {fieldError('completion_date')}
                            </label>
                            <label className="proposal-field proposal-field-full">
                                Proposal document (.doc, .docx, or .pdf) *
                                <input name="proposal_document" type="file" accept=".doc,.docx,.pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/pdf" required aria-invalid={Boolean(errors.proposal_document)} />
                                {fieldError('proposal_document')}
                            </label>
                        </div>
                        <button className="button-primary proposal-submit" type="submit" disabled={submitting}>
                            {submitting ? 'Submitting proposal…' : 'Submit Book Proposal'} <ArrowRight size={15} />
                        </button>
                    </form>
                </div>
                <aside className="proposal-email-card">
                    <div className="proposal-option-label">Option B · Direct Email Submission</div>
                    <h2>Prefer Direct Email Submission?</h2>
                    <p>Authors and editors may also submit their complete Book Proposal directly to our Editorial Office via email.</p>
                    <a className="proposal-editor-email" href={`mailto:editor.ebooks@rasaedu.org?subject=${encodeURIComponent('Book Proposal – [Your Full Name] – [Proposed Book Title]')}`}>editor.ebooks@rasaedu.org</a>
                    <h3>Required email subject line</h3>
                    <p className="proposal-subject">Book Proposal – [Your Full Name] – [Proposed Book Title]</p>
                    <h3>Attachment to include</h3>
                    <p>Attach one complete Word (.doc/.docx) or PDF proposal document containing all items in the guidelines.</p>
                    <div className="proposal-support">
                        <strong>Need assistance?</strong>
                        <span>For queries regarding the submission process, contact <a href="mailto:support@rasaedu.org">support@rasaedu.org</a>.</span>
                    </div>
                </aside>
            </section>
            <div className="proposal-browse-link"><button className="link-button" onClick={onBrowse}>Browse Ebooks <ArrowRight size={15} /></button></div>
        </main>
    );
}

function Footer({
    onHome, onBrowse, onAbout, onHelp, onProposal, onPolicies, onContact, settings,
}: {
    onHome: () => void;
    onBrowse: () => void;
    onAbout: () => void;
    onHelp: () => void;
    onProposal: () => void;
    onPolicies: (section?: 'terms' | 'privacy') => void;
    onContact: () => void;
    settings: PublisherSettings;
}) {
    return (
        <footer className="site-footer">
            <div className="footer-main-inner">
                <div className="footer-grid">
                    <section className="footer-about" aria-labelledby="footer-about-heading">
                        <button className="footer-brand" onClick={onHome} aria-label="Return to RASA Ebooks home">
                            <picture>
                                <source srcSet={window.rasaAssetUrls?.logoWebp ?? '/downloads/logo.webp'} type="image/webp" />
                                <img src={window.rasaAssetUrls?.logoFallback ?? '/downloads/logo.png'} alt="" width={58} height={58} loading="lazy" decoding="async" />
                            </picture>
                            <span>RASA <em>Ebooks</em></span>
                        </button>
                        <h2 id="footer-about-heading">About RASA Ebooks</h2>
                        <p><strong>{settings.imprint_name}</strong> is the academic book publishing imprint of <strong>{settings.publisher_name}</strong>.</p>
                    </section>
                    <nav className="footer-column" aria-label="Footer navigation">
                        <strong>Navigation</strong>
                        <button onClick={onHome}>Home</button>
                        <button onClick={onAbout}>About Us</button>
                        <button onClick={onBrowse}>Browse Ebooks</button>
                        <button onClick={onProposal}>Submit Proposal</button>
                        <button onClick={onHelp}>FAQs</button>
                    </nav>
                    <nav className="footer-column" aria-label="Policies and legal">
                        <strong>Policies &amp; Legal</strong>
                        <button onClick={() => onPolicies('terms')}>Terms &amp; Conditions</button>
                        <button onClick={() => onPolicies('privacy')}>Privacy Policy</button>
                    </nav>
                    <div className="footer-column footer-contact">
                        <strong>Contact Us</strong>
                        <button onClick={onContact}>Contact RASA Ebooks</button>
                        <a href="mailto:editor.ebooks@rasaedu.org"><Mail size={18} /><span>editor.ebooks@rasaedu.org</span></a>
                        <a href="tel:+918121184095"><Phone size={18} /><span>81211 84095</span></a>
                        <span className="footer-location"><MapPin size={18} /><span>Hyderabad, Telangana, India</span></span>
                    </div>
                </div>
            </div>
            <div className="footer-bottom">
                <div className="footer-bottom-inner">
                    © 2026 {settings.publisher_name}. Reuse rights are shown on each book.
                </div>
            </div>
        </footer>
    );
}

const rootElement = document.getElementById('app');
if (!rootElement) throw new Error('The application root element is missing.');
createRoot(rootElement).render(<React.StrictMode><App /></React.StrictMode>);
