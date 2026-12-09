'use client';

import React, { useState, useMemo, useEffect } from 'react';
import {
  Search,
  ShoppingBag,
  Menu,
  X,
  ArrowRight,
  ChevronLeft,
  ChevronRight,
  Trash2,
  Truck,
  Heart,
  SlidersHorizontal,
  CheckCircle2,
  MapPin,
  Ruler,
  UserCheck,
  RotateCcw,
  Mail,
  Phone,
  Clock,
  Send,
  MessageSquare,
  Minus,
  Plus,
  ZoomIn,
} from 'lucide-react';
import {
  TEE_FIT_SERIES,
  SIDEBAR_TAXONOMY,
  Product,
  SizeOption,
  formatLKR,
} from '@/lib/catalog-data';
import {
  fetchStorefront,
  fetchTeamwearItem,
  placeOrder,
  registerMember,
  loginMember,
  logoutMember,
  fetchMemberMe,
  fetchMemberOrders,
  updateMemberProfile,
  updateMemberPassword,
  getMemberToken,
  type ApiBanner,
  type ApiCategory,
  type ApiMember,
  type ApiOrder,
  type ApiSchool,
  type ApiTag,
  type ApiTeamwearCategory,
  type ApiTeamwearItem,
} from '@/lib/api';
import {
  blockBody,
  blockStyle,
  blockUrl,
  indexContentBlocks,
  type ContentBlockMap,
} from '@/lib/content-blocks';
import { mapApiProduct, mapApiTaxonomy } from '@/lib/map-api-product';
import { isValidPhone, PHONE_ERROR, sanitizePhoneInput } from '@/lib/phone';
import { buildWhatsAppUrl, getWhatsAppNumber, openWhatsApp } from '@/lib/whatsapp';
import { motion, AnimatePresence } from 'motion/react';
import GarmentVisual from '@/components/GarmentVisual';
import HeroBannerSlider from '@/components/HeroBannerSlider';
import ProductMedia, { getProductGalleryUrls } from '@/components/ProductMedia';
import TeamwearCatalogSection from '@/components/TeamwearCatalogSection';
import TeamwearPreorderModal from '@/components/TeamwearPreorderModal';
import TeamwearSection from '@/components/TeamwearSection';
import ShareRow from '@/components/ShareRow';
import SizeChartTable, { hasSizeChart } from '@/components/SizeChartTable';
import PaginationControls from '@/components/PaginationControls';
import { openFacebookShare, openWhatsAppShare } from '@/components/SocialShareIcons';

export interface CartItem {
  product: Product;
  size: SizeOption;
  quantity: number;
}

type CustomerCheckoutDetails = {
  firstName: string;
  lastName: string;
  email: string;
  phone: string;
  address: string;
  city: string;
};

type CompletedOrderReceipt = {
  orderId: string;
  paymentId: string;
  amount: number;
  customer: CustomerCheckoutDetails;
  paymentMethod: string;
  paidAt: string;
  itemCount: number;
};

type ActiveView =
  | 'home'
  | 'shop'
  | 'pdp'
  | 'cart'
  | 'about'
  | 'contact'
  | 'teamwear'
  | 'teamwearCatalog'
  | 'teamwearPdp'
  | 'wishlist'
  | 'memberOrders'
  | 'memberAccount';

type SidebarTaxonomy = typeof SIDEBAR_TAXONOMY;

const ALL_SIZES: SizeOption[] = ['XS', 'S', 'M', 'L', 'XL', '2XL'];
const SHOP_PAGE_SIZE = 16;
const ROUTABLE_VIEWS: ActiveView[] = [
  'home',
  'shop',
  'cart',
  'about',
  'contact',
  'teamwear',
  'wishlist',
];

const HASH_TO_VIEW: Record<string, ActiveView> = {
  home: 'home',
  shop: 'shop',
  cart: 'cart',
  about: 'about',
  contact: 'contact',
  teamwear: 'teamwear',
  'teamwear-catalog': 'teamwearCatalog',
  wishlist: 'wishlist',
  memberOrders: 'memberOrders',
  memberAccount: 'memberAccount',
};
const EMPTY_CUSTOMER: CustomerCheckoutDetails = {
  firstName: '',
  lastName: '',
  email: '',
  phone: '',
  address: '',
  city: '',
};

function parseLocationHash(): {
  view: ActiveView;
  productSlug: string | null;
  teamwearSlug: string | null;
} {
  if (typeof window === 'undefined') {
    return { view: 'home', productSlug: null, teamwearSlug: null };
  }
  const raw = window.location.hash.replace(/^#/, '').trim();
  if (!raw) {
    return { view: 'home', productSlug: null, teamwearSlug: null };
  }
  if (raw.startsWith('product/')) {
    const slug = decodeURIComponent(raw.slice('product/'.length));
    return { view: 'pdp', productSlug: slug || null, teamwearSlug: null };
  }
  if (raw.startsWith('teamwear/')) {
    const slug = decodeURIComponent(raw.slice('teamwear/'.length));
    return { view: 'teamwearPdp', productSlug: null, teamwearSlug: slug || null };
  }
  if (HASH_TO_VIEW[raw]) {
    return { view: HASH_TO_VIEW[raw], productSlug: null, teamwearSlug: null };
  }
  if ((ROUTABLE_VIEWS as string[]).includes(raw)) {
    return { view: raw as ActiveView, productSlug: null, teamwearSlug: null };
  }
  return { view: 'home', productSlug: null, teamwearSlug: null };
}

function hashForView(
  view: ActiveView,
  productSlug?: string | null,
  teamwearSlug?: string | null
): string {
  if (view === 'home') return '';
  if (view === 'pdp') {
    return productSlug ? `#product/${encodeURIComponent(productSlug)}` : '#shop';
  }
  if (view === 'teamwearPdp') {
    return teamwearSlug ? `#teamwear/${encodeURIComponent(teamwearSlug)}` : '#teamwear';
  }
  if (view === 'teamwearCatalog') {
    return '#teamwear-catalog';
  }
  return `#${view}`;
}

function writeLocationHash(
  view: ActiveView,
  productSlug?: string | null,
  teamwearSlug?: string | null
) {
  if (typeof window === 'undefined') return;
  const next = hashForView(view, productSlug, teamwearSlug);
  const current = window.location.hash || '';
  if (current === next) return;
  if (!next) {
    window.history.pushState(null, '', `${window.location.pathname}${window.location.search}`);
    return;
  }
  window.location.hash = next;
}

export default function HeyrakiEcommerceStore() {
  // Navigation & View State (URL hash restored after mount to survive refresh)
  const [activeView, setActiveView] = useState<ActiveView>('home');
  const [previousView, setPreviousView] = useState<ActiveView>('home');
  const [pendingProductSlug, setPendingProductSlug] = useState<string | null>(null);
  const [pendingTeamwearSlug, setPendingTeamwearSlug] = useState<string | null>(null);
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [mobileFilterOpen, setMobileFilterOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);

  // Contact Us Form State
  const [contactForm, setContactForm] = useState({
    name: '',
    email: '',
    phone: '',
    topic: 'Order & Sizing Support',
    message: '',
  });
  const [contactSubmitted, setContactSubmitted] = useState(false);

  // Catalog Filters
  const [selectedCategory, setSelectedCategory] = useState<string | 'All'>('All');
  const [selectedSubcategory, setSelectedSubcategory] = useState<string | 'All'>('T-Shirts');
  const [selectedSeriesId, setSelectedSeriesId] = useState<string | 'All'>('All');
  const [selectedDropId, setSelectedDropId] = useState<string | 'All'>('All');
  const [selectedSizeFilter, setSelectedSizeFilter] = useState<SizeOption | 'All'>('All');
  const [searchQuery, setSearchQuery] = useState('');
  const [sortBy, setSortBy] = useState<'featured' | 'price-asc' | 'price-desc'>('featured');
  const [shopPage, setShopPage] = useState(1);

  // Catalog from Laravel API
  const [products, setProducts] = useState<Product[]>([]);
  const [sidebarTaxonomy, setSidebarTaxonomy] = useState<SidebarTaxonomy>(SIDEBAR_TAXONOMY);
  const [apiCategories, setApiCategories] = useState<ApiCategory[]>([]);
  const [banners, setBanners] = useState<ApiBanner[]>([]);
  const [teamwearItems, setTeamwearItems] = useState<ApiTeamwearItem[]>([]);
  const [teamwearCategories, setTeamwearCategories] = useState<ApiTeamwearCategory[]>([]);
  const [contentBlocks, setContentBlocks] = useState<ContentBlockMap>({});
  const [schools, setSchools] = useState<ApiSchool[]>([]);
  const [catalogLoading, setCatalogLoading] = useState(true);
  const [catalogError, setCatalogError] = useState<string | null>(null);

  // Product Detail Page (PDP) State
  const [selectedProduct, setSelectedProduct] = useState<Product | null>(null);
  const [selectedTeamwear, setSelectedTeamwear] = useState<ApiTeamwearItem | null>(null);
  const [teamwearSecondaryIndex, setTeamwearSecondaryIndex] = useState(0);
  const [teamwearZoomIndex, setTeamwearZoomIndex] = useState<number | null>(null);
  const [teamwearZoomScaled, setTeamwearZoomScaled] = useState(false);
  const [teamwearPreorderOpen, setTeamwearPreorderOpen] = useState(false);
  const [shareCopied, setShareCopied] = useState(false);
  const [selectedSize, setSelectedSize] = useState<SizeOption>('XL');
  /** Secondary PDP pane gallery index (main/left pane always stays on image 0). */
  const [pdpSecondaryIndex, setPdpSecondaryIndex] = useState(1);
  const [pdpZoomIndex, setPdpZoomIndex] = useState<number | null>(null);
  const [pdpZoomScaled, setPdpZoomScaled] = useState(false);
  const [favourites, setFavourites] = useState<string[]>([]);
  const [recommendCarouselOffset, setRecommendCarouselOffset] = useState(0);
  const [homeTeeTab, setHomeTeeTab] = useState<string>('ALL');
  const [catalogTags, setCatalogTags] = useState<ApiTag[]>([]);

  // Modals (Page 4 Added to Cart, Size Guide, In-Store Stock, Dummy Auth)
  const [addedToCartModalItem, setAddedToCartModalItem] = useState<CartItem | null>(null);
  const [sizeGuideOpen, setSizeGuideOpen] = useState(false);
  const [storeStockModalOpen, setStoreStockModalOpen] = useState(false);
  const [authModalOpen, setAuthModalOpen] = useState(false);
  const [authMode, setAuthMode] = useState<'login' | 'register'>('login');
  const [member, setMember] = useState<ApiMember | null>(null);
  const [memberOrders, setMemberOrders] = useState<ApiOrder[]>([]);
  const [memberOrdersLoading, setMemberOrdersLoading] = useState(false);
  const [authSubmitting, setAuthSubmitting] = useState(false);
  const [authError, setAuthError] = useState<string | null>(null);
  const [authForm, setAuthForm] = useState({
    name: '',
    email: '',
    phone: '',
    whatsapp: '',
    password: '',
    password_confirmation: '',
  });
  const [profileForm, setProfileForm] = useState({
    name: '',
    email: '',
    phone: '',
    whatsapp: '',
    address: '',
    city: '',
  });
  const [passwordForm, setPasswordForm] = useState({
    current_password: '',
    password: '',
    password_confirmation: '',
  });
  const [profileSaving, setProfileSaving] = useState(false);
  const [passwordSaving, setPasswordSaving] = useState(false);
  const [profileMessage, setProfileMessage] = useState<string | null>(null);
  const [profileError, setProfileError] = useState<string | null>(null);
  const [passwordMessage, setPasswordMessage] = useState<string | null>(null);
  const [passwordError, setPasswordError] = useState<string | null>(null);

  // Cart starts empty — filled by shop/PDP actions
  const [cart, setCart] = useState<CartItem[]>([]);

  // Checkout customer + receipt state (WhatsApp; COD paused)
  const [customerDetails, setCustomerDetails] = useState<CustomerCheckoutDetails>(EMPTY_CUSTOMER);
  const [completedReceipt, setCompletedReceipt] = useState<CompletedOrderReceipt | null>(null);
  const [orderSubmitting, setOrderSubmitting] = useState(false);
  const [orderError, setOrderError] = useState<string | null>(null);

  const announcementBanner = useMemo(
    () => banners.find((b) => b.placement === 'announcement') || null,
    [banners]
  );
  const heroBanners = useMemo(
    () =>
      banners
        .filter((b) => b.placement === 'hero')
        .slice()
        .sort((a, b) => a.sort_order - b.sort_order),
    [banners]
  );
  const secondaryBanner = useMemo(
    () => banners.find((b) => b.placement === 'home_secondary') || null,
    [banners]
  );
  const featuredBanners = useMemo(
    () =>
      banners
        .filter((b) => b.placement === 'home_featured')
        .slice()
        .sort((a, b) => a.sort_order - b.sort_order),
    [banners]
  );
  const teamwearBanners = useMemo(
    () =>
      banners
        .filter((b) => b.placement === 'teamwear')
        .slice()
        .sort((a, b) => a.sort_order - b.sort_order),
    [banners]
  );

  /** Latest Drops cards from API products (drop_label) with backend cover images */
  const latestDrops = useMemo(() => {
    const byDrop = new Map<string, Product[]>();
    for (const product of products) {
      if (!product.dropId) continue;
      const list = byDrop.get(product.dropId) || [];
      list.push(product);
      byDrop.set(product.dropId, list);
    }

    const fromLabels = Array.from(byDrop.entries())
      .slice(0, 3)
      .map(([dropId, items]) => {
        const cover = items.find((item) => Boolean(item.imageUrl)) || items[0];
        return {
          id: dropId,
          title: dropId,
          tag: cover.tag,
          subtitle: cover.gsm || cover.seriesId || 'Studio Drop',
          description: cover.description,
          product: cover,
        };
      });

    if (fromLabels.length > 0) return fromLabels;

    // Fallback: first 3 catalog products with backend images
    return products.slice(0, 3).map((cover) => ({
      id: cover.slug || cover.id,
      title: cover.name,
      tag: cover.tag,
      subtitle: cover.gsm || cover.brandName || 'Heyraki',
      description: cover.description,
      product: cover,
    }));
  }, [products]);

  const footerShopCategories = useMemo(() => {
    const parents = [...apiCategories]
      .filter((c) => c.type === 'category')
      .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));

    const links: { key: string; label: string; category: string; subcategory: string }[] = [];

    for (const parent of parents) {
      const children = [...(parent.children || [])]
        .filter((s) => s.type === 'subcategory' && s.show_in_footer)
        .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));

      for (const sub of children) {
        links.push({
          key: `${parent.id}-${sub.id}`,
          label: `${parent.name} · ${sub.name}`,
          category: parent.name,
          subcategory: sub.name,
        });
      }
    }

    return links;
  }, [apiCategories]);

  const footerSeriesLinks = useMemo(() => {
    const parents = [...apiCategories]
      .filter((c) => c.type === 'category')
      .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));

    const links: { key: string; label: string; category: string; subcategory: string }[] = [];

    for (const parent of parents) {
      const children = [...(parent.children || [])]
        .filter((s) => s.type === 'subcategory' && s.show_in_series)
        .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));

      for (const sub of children) {
        links.push({
          key: `series-${parent.id}-${sub.id}`,
          label: sub.name,
          category: parent.name,
          subcategory: sub.name,
        });
      }
    }

    return links;
  }, [apiCategories]);

  const teamwearHubItems = useMemo(
    () => teamwearItems.filter((item) => item.show_on_teamwear !== false),
    [teamwearItems]
  );

  const teamwearCatalogItems = useMemo(
    () => teamwearItems.filter((item) => Boolean(item.show_on_catalog)),
    [teamwearItems]
  );

  useEffect(() => {
    const controller = new AbortController();

    async function loadCatalog() {
      setCatalogLoading(true);
      setCatalogError(null);
      try {
        const storefront = await fetchStorefront({ signal: controller.signal });
        if (controller.signal.aborted) return;
        setProducts(storefront.products.map(mapApiProduct));
        setApiCategories(storefront.categories);
        const mappedTaxonomy = mapApiTaxonomy(storefront.categories);
        setSidebarTaxonomy(mappedTaxonomy.length > 0 ? mappedTaxonomy : SIDEBAR_TAXONOMY);
        setBanners(storefront.banners);
        setTeamwearItems(storefront.teamwear);
        setTeamwearCategories(storefront.teamwear_categories);
        setSchools(storefront.schools);
        setContentBlocks(indexContentBlocks(storefront.content_blocks));
        setCatalogTags(storefront.tags);
        setHomeTeeTab((prev) =>
          prev === 'ALL' || storefront.tags.some((t) => t.name === prev) ? prev : 'ALL'
        );
      } catch (err) {
        if (controller.signal.aborted || (err instanceof DOMException && err.name === 'AbortError')) {
          return;
        }
        setCatalogError(err instanceof Error ? err.message : 'Failed to load catalog');
        setProducts([]);
        setApiCategories([]);
        setTeamwearItems([]);
        setTeamwearCategories([]);
        setSchools([]);
      } finally {
        if (!controller.signal.aborted) setCatalogLoading(false);
      }
    }

    loadCatalog();
    return () => {
      controller.abort();
    };
  }, []);

  const applyMemberToCheckout = (profile: ApiMember, force = false) => {
    const parts = profile.name.trim().split(/\s+/);
    const firstName = parts[0] || '';
    const lastName = parts.slice(1).join(' ');
    setCustomerDetails((prev) => ({
      ...prev,
      firstName: force || !prev.firstName ? firstName : prev.firstName,
      lastName: force || !prev.lastName ? lastName : prev.lastName,
      email: force || !prev.email ? profile.email : prev.email,
      phone: force || !prev.phone ? profile.phone : prev.phone,
      address: force || !prev.address ? profile.address || prev.address : prev.address,
      city: force || !prev.city ? profile.city || prev.city : prev.city,
    }));
  };

  useEffect(() => {
    let cancelled = false;

    async function restoreMember() {
      if (!getMemberToken()) return;
      try {
        const profile = await fetchMemberMe();
        if (cancelled) return;
        setMember(profile);
        syncProfileForm(profile);
        applyMemberToCheckout(profile);
      } catch {
        if (cancelled) return;
        setMember(null);
      }
    }

    restoreMember();
    return () => {
      cancelled = true;
    };
  }, []);

  const openAuthModal = (mode: 'login' | 'register' = 'login') => {
    setAuthMode(mode);
    setAuthError(null);
    setAuthModalOpen(true);
  };

  const handleAuthSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (authSubmitting) return;
    setAuthSubmitting(true);
    setAuthError(null);
    try {
      if (authMode === 'register') {
        if (!isValidPhone(authForm.phone) || !isValidPhone(authForm.whatsapp)) {
          setAuthError(PHONE_ERROR);
          return;
        }
        const result = await registerMember({
          name: authForm.name.trim(),
          email: authForm.email.trim(),
          phone: sanitizePhoneInput(authForm.phone),
          whatsapp: sanitizePhoneInput(authForm.whatsapp),
          password: authForm.password,
          password_confirmation: authForm.password_confirmation,
        });
        setMember(result.member);
        syncProfileForm(result.member);
        applyMemberToCheckout(result.member, true);
      } else {
        const result = await loginMember({
          email: authForm.email.trim(),
          password: authForm.password,
        });
        setMember(result.member);
        syncProfileForm(result.member);
        applyMemberToCheckout(result.member, true);
      }
      setAuthForm({
        name: '',
        email: '',
        phone: '',
        whatsapp: '',
        password: '',
        password_confirmation: '',
      });
      setAuthModalOpen(false);
    } catch (err) {
      setAuthError(err instanceof Error ? err.message : 'Authentication failed');
    } finally {
      setAuthSubmitting(false);
    }
  };

  const handleMemberLogout = async () => {
    try {
      await logoutMember();
    } catch {
      // token cleared in api helper
    }
    setMember(null);
    setMemberOrders([]);
    if (activeView === 'memberOrders' || activeView === 'memberAccount') {
      navigateTo('home');
    }
  };

  const syncProfileForm = (profile: ApiMember) => {
    setProfileForm({
      name: profile.name || '',
      email: profile.email || '',
      phone: profile.phone || '',
      whatsapp: profile.whatsapp || '',
      address: profile.address || '',
      city: profile.city || '',
    });
  };

  const openMemberAccount = () => {
    if (!member) {
      openAuthModal('login');
      return;
    }
    syncProfileForm(member);
    setProfileMessage(null);
    setProfileError(null);
    setPasswordMessage(null);
    setPasswordError(null);
    setPasswordForm({
      current_password: '',
      password: '',
      password_confirmation: '',
    });
    navigateTo('memberAccount');
  };

  const handleProfileSave = async (e: React.FormEvent) => {
    e.preventDefault();
    if (profileSaving || !member) return;
    if (!isValidPhone(profileForm.phone) || !isValidPhone(profileForm.whatsapp)) {
      setProfileError(PHONE_ERROR);
      return;
    }
    setProfileSaving(true);
    setProfileError(null);
    setProfileMessage(null);
    try {
      const updated = await updateMemberProfile({
        name: profileForm.name.trim(),
        email: profileForm.email.trim(),
        phone: sanitizePhoneInput(profileForm.phone),
        whatsapp: sanitizePhoneInput(profileForm.whatsapp),
        address: profileForm.address.trim() || null,
        city: profileForm.city.trim() || null,
      });
      setMember(updated);
      syncProfileForm(updated);
      applyMemberToCheckout(updated, true);
      setProfileMessage('Profile saved.');
    } catch (err) {
      setProfileError(err instanceof Error ? err.message : 'Failed to save profile');
    } finally {
      setProfileSaving(false);
    }
  };

  const handlePasswordSave = async (e: React.FormEvent) => {
    e.preventDefault();
    if (passwordSaving || !member) return;
    setPasswordSaving(true);
    setPasswordError(null);
    setPasswordMessage(null);
    try {
      await updateMemberPassword({
        current_password: passwordForm.current_password,
        password: passwordForm.password,
        password_confirmation: passwordForm.password_confirmation,
      });
      setPasswordForm({
        current_password: '',
        password: '',
        password_confirmation: '',
      });
      setPasswordMessage('Password updated.');
    } catch (err) {
      setPasswordError(err instanceof Error ? err.message : 'Failed to update password');
    } finally {
      setPasswordSaving(false);
    }
  };

  const loadMemberOrders = async () => {
    if (!member) {
      openAuthModal('login');
      return;
    }
    setMemberOrdersLoading(true);
    navigateTo('memberOrders');
    try {
      const orders = await fetchMemberOrders();
      setMemberOrders(orders);
    } catch (err) {
      setMemberOrders([]);
      setAuthError(err instanceof Error ? err.message : 'Failed to load orders');
    } finally {
      setMemberOrdersLoading(false);
    }
  };

  // Navigate Helper — keep URL hash in sync so refresh stays on the same page
  const navigateTo = (
    view: ActiveView,
    productSlug?: string | null,
    teamwearSlug?: string | null
  ) => {
    setPreviousView(activeView);
    setActiveView(view);
    if (view !== 'pdp') {
      setPendingProductSlug(null);
      setPdpZoomIndex(null);
      setPdpZoomScaled(false);
    } else if (productSlug) {
      setPendingProductSlug(productSlug);
    }
    if (view !== 'teamwearPdp') {
      setPendingTeamwearSlug(null);
      setSelectedTeamwear(null);
      setTeamwearPreorderOpen(false);
      setTeamwearZoomIndex(null);
      setTeamwearZoomScaled(false);
      setTeamwearSecondaryIndex(0);
    } else if (teamwearSlug) {
      setPendingTeamwearSlug(teamwearSlug);
    }
    setMobileMenuOpen(false);
    writeLocationHash(
      view,
      view === 'pdp' ? productSlug ?? selectedProduct?.slug ?? pendingProductSlug : null,
      view === 'teamwearPdp'
        ? teamwearSlug ?? selectedTeamwear?.slug ?? pendingTeamwearSlug
        : null
    );
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  // Open Product Detail Page (Page 3)
  const openProductDetail = (product: Product) => {
    setSelectedProduct(product);
    setPendingProductSlug(product.slug || product.id);
    const defaultSize = product.availableSizes.includes('XL')
      ? 'XL'
      : product.availableSizes[0] || 'M';
    setSelectedSize(defaultSize);
    setPdpSecondaryIndex(1);
    setPdpZoomIndex(null);
    setPdpZoomScaled(false);
    setShareCopied(false);
    navigateTo('pdp', product.slug || product.id);
  };

  const openTeamwearDetail = (item: ApiTeamwearItem) => {
    setTeamwearSecondaryIndex(0);
    setTeamwearZoomIndex(null);
    setTeamwearZoomScaled(false);
    setSelectedTeamwear(item);
    setPendingTeamwearSlug(item.slug);
    setTeamwearPreorderOpen(false);
    setShareCopied(false);
    navigateTo('teamwearPdp', null, item.slug);
  };

  const teamwearGalleryUrls = useMemo(() => {
    if (!selectedTeamwear) return [];
    const images = selectedTeamwear.images || [];
    if (images.length > 0) {
      return [...images]
        .sort((a, b) => {
          if (a.is_primary === b.is_primary) return a.sort_order - b.sort_order;
          return a.is_primary ? -1 : 1;
        })
        .map((img) => img.url)
        .filter(Boolean);
    }
    return selectedTeamwear.image_url ? [selectedTeamwear.image_url] : [];
  }, [selectedTeamwear]);

  const productShareUrl = () => {
    if (typeof window === 'undefined' || !selectedProduct) return '';
    const slug = selectedProduct.slug || selectedProduct.id;
    return `${window.location.origin}${window.location.pathname}${window.location.search}#product/${encodeURIComponent(slug)}`;
  };

  const teamwearShareUrl = () => {
    if (typeof window === 'undefined' || !selectedTeamwear) return '';
    return `${window.location.origin}${window.location.pathname}${window.location.search}#teamwear/${encodeURIComponent(selectedTeamwear.slug)}`;
  };

  const shareProductWhatsApp = () => {
    if (!selectedProduct) return;
    const url = productShareUrl();
    openWhatsAppShare(`Check out ${selectedProduct.name} on Heyraki\n${url}`);
  };

  const shareProductFacebook = () => {
    openFacebookShare(productShareUrl());
  };

  const copyProductLink = async () => {
    const url = productShareUrl();
    if (!url) return;
    try {
      await navigator.clipboard.writeText(url);
      setShareCopied(true);
      window.setTimeout(() => setShareCopied(false), 2000);
    } catch {
      window.prompt('Copy this link:', url);
    }
  };

  const shareTeamwearWhatsApp = () => {
    if (!selectedTeamwear) return;
    const url = teamwearShareUrl();
    openWhatsAppShare(`Check out ${selectedTeamwear.name} on Heyraki\n${url}`);
  };

  const shareTeamwearFacebook = () => {
    openFacebookShare(teamwearShareUrl());
  };

  const copyTeamwearLink = async () => {
    const url = teamwearShareUrl();
    if (!url) return;
    try {
      await navigator.clipboard.writeText(url);
      setShareCopied(true);
      window.setTimeout(() => setShareCopied(false), 2000);
    } catch {
      window.prompt('Copy this link:', url);
    }
  };

  // Restore PDP product after catalog loads / on refresh
  useEffect(() => {
    if (!pendingProductSlug || products.length === 0) return;
    const match = products.find(
      (p) => p.slug === pendingProductSlug || p.id === pendingProductSlug
    );
    if (!match) {
      setActiveView('shop');
      setPendingProductSlug(null);
      writeLocationHash('shop');
      return;
    }
    setSelectedProduct(match);
    const defaultSize = match.availableSizes.includes('XL')
      ? 'XL'
      : match.availableSizes[0] || 'M';
    setSelectedSize(defaultSize);
    if (activeView !== 'pdp') {
      setActiveView('pdp');
    }
  }, [products, pendingProductSlug, activeView]);

  // Restore teamwear PDP after catalog loads / on refresh / deep link
  useEffect(() => {
    if (!pendingTeamwearSlug) return;
    if (catalogLoading) return;

    const localMatch = teamwearItems.find((item) => item.slug === pendingTeamwearSlug);
    if (localMatch) {
      setSelectedTeamwear(localMatch);
      setActiveView((view) => (view === 'teamwearPdp' ? view : 'teamwearPdp'));
      return;
    }

    const controller = new AbortController();
    fetchTeamwearItem(pendingTeamwearSlug, { signal: controller.signal })
      .then((item) => {
        if (controller.signal.aborted) return;
        setSelectedTeamwear(item);
        setTeamwearItems((prev) =>
          prev.some((existing) => existing.slug === item.slug) ? prev : [...prev, item]
        );
        setActiveView('teamwearPdp');
      })
      .catch((err) => {
        if (controller.signal.aborted || (err instanceof DOMException && err.name === 'AbortError')) {
          return;
        }
        setSelectedTeamwear(null);
        setPendingTeamwearSlug(null);
        setActiveView('teamwear');
        writeLocationHash('teamwear');
      });

    return () => {
      controller.abort();
    };
    // Intentionally omit teamwearItems / activeView so appending a fetched item does not re-fire.
    // eslint-disable-next-line react-hooks/exhaustive-deps -- pending slug + catalog gate only
  }, [pendingTeamwearSlug, catalogLoading]);

  // Restore view from hash on first load / refresh
  useEffect(() => {
    const route = parseLocationHash();
    setActiveView(route.view);
    setPendingProductSlug(route.productSlug);
    setPendingTeamwearSlug(route.teamwearSlug);
  }, []);

  // Browser back/forward + manual hash edits
  useEffect(() => {
    const onHashChange = () => {
      const route = parseLocationHash();
      setActiveView(route.view);
      setPendingProductSlug(route.productSlug);
      setPendingTeamwearSlug(route.teamwearSlug);
      if (route.view !== 'pdp') {
        setSelectedProduct(null);
      }
      if (route.view !== 'teamwearPdp') {
        setSelectedTeamwear(null);
        setTeamwearPreorderOpen(false);
      }
    };
    window.addEventListener('hashchange', onHashChange);
    return () => window.removeEventListener('hashchange', onHashChange);
  }, []);

  // Navigate to Shop with specific filters
  const openShopWithFilter = (opts?: {
    category?: string | 'All';
    subcategory?: string | 'All';
    seriesId?: string | 'All';
    dropId?: string | 'All';
  }) => {
    setSelectedCategory(opts?.category ?? 'All');
    setSelectedSubcategory(opts?.subcategory ?? 'All');
    setSelectedSeriesId(opts?.seriesId ?? 'All');
    setSelectedDropId(opts?.dropId ?? 'All');
    setSelectedSizeFilter('All');
    navigateTo('shop');
  };

  // Reset all catalog filters
  const resetCatalogFilters = () => {
    setSelectedCategory('All');
    setSelectedSubcategory('All');
    setSelectedSeriesId('All');
    setSelectedDropId('All');
    setSelectedSizeFilter('All');
    setSearchQuery('');
    setSortBy('featured');
  };

  // Filtered Products for Shop Catalog (Page 2)
  const filteredProducts = useMemo(() => {
    return products.filter((item) => {
      if (
        selectedCategory !== 'All' &&
        item.category !== selectedCategory &&
        item.tag !== (selectedCategory === 'Event Tees' ? 'LIMITED' : undefined)
      )
        return false;
      if (selectedSubcategory !== 'All' && item.subcategory !== selectedSubcategory) return false;
      if (selectedSeriesId !== 'All' && item.seriesId !== selectedSeriesId) return false;
      if (selectedDropId !== 'All' && item.dropId !== selectedDropId) return false;
      if (selectedSizeFilter !== 'All' && !item.availableSizes.includes(selectedSizeFilter))
        return false;
      if (searchQuery.trim() !== '') {
        const q = searchQuery.toLowerCase();
        const matchName = item.name.toLowerCase().includes(q);
        const matchSub = item.subcategory.toLowerCase().includes(q);
        const matchDesc = item.description.toLowerCase().includes(q);
        const matchCode = item.graphicCode.toLowerCase().includes(q);
        if (!matchName && !matchSub && !matchDesc && !matchCode) return false;
      }
      return true;
    }).sort((a, b) => {
      if (sortBy === 'price-asc') return a.price - b.price;
      if (sortBy === 'price-desc') return b.price - a.price;
      return 0;
    });
  }, [
    products,
    selectedCategory,
    selectedSubcategory,
    selectedSeriesId,
    selectedDropId,
    selectedSizeFilter,
    searchQuery,
    sortBy,
  ]);

  useEffect(() => {
    setShopPage(1);
  }, [
    selectedCategory,
    selectedSubcategory,
    selectedSeriesId,
    selectedDropId,
    selectedSizeFilter,
    searchQuery,
    sortBy,
  ]);

  const shopTotalPages = Math.max(1, Math.ceil(filteredProducts.length / SHOP_PAGE_SIZE));
  const shopSafePage = Math.min(shopPage, shopTotalPages);
  const paginatedShopProducts = useMemo(
    () =>
      filteredProducts.slice(
        (shopSafePage - 1) * SHOP_PAGE_SIZE,
        shopSafePage * SHOP_PAGE_SIZE
      ),
    [filteredProducts, shopSafePage]
  );

  // Cart Calculations
  const totalCartItems = useMemo(
    () => cart.reduce((acc, item) => acc + item.quantity, 0),
    [cart]
  );
  const totalProductCost = useMemo(
    () => cart.reduce((acc, item) => acc + item.product.price * item.quantity, 0),
    [cart]
  );

  // Add to Cart Handler -> Opens Page 4 "Added To Cart" Modal Overlay
  const handleAddToCart = (product: Product, size: SizeOption) => {
    const maxStock =
      product.onlineSizeStocks?.[size] ?? product.sizeStocks?.[size] ?? 0;
    if (maxStock <= 0) {
      window.alert(`Size ${size} is out of stock.`);
      return;
    }

    const existing = cart.find((i) => i.product.id === product.id && i.size === size);
    if (existing && existing.quantity >= maxStock) {
      window.alert(`Only ${maxStock} in stock for size ${size}.`);
      return;
    }

    const nextQty = (existing?.quantity ?? 0) + 1;
    const newItem: CartItem = { product, size, quantity: nextQty };
    setCart((prev) => {
      const existingIndex = prev.findIndex(
        (i) => i.product.id === product.id && i.size === size
      );
      if (existingIndex > -1) {
        const updated = [...prev];
        updated[existingIndex] = {
          ...updated[existingIndex],
          quantity: Math.min(updated[existingIndex].quantity + 1, maxStock),
        };
        return updated;
      }
      return [...prev, { product, size, quantity: 1 }];
    });
    setAddedToCartModalItem(newItem);
    setCompletedReceipt(null);
  };

  const maxOnlineStockFor = (product: Product, size: SizeOption) =>
    product.onlineSizeStocks?.[size] ?? product.sizeStocks?.[size] ?? 0;

  const handleUpdateQuantity = (productId: string, size: SizeOption, quantity: number) => {
    if (quantity <= 0) {
      handleRemoveFromCart(productId, size);
      return;
    }
    setCart((prev) => {
      let stockWarning: string | null = null;
      const next = prev.map((item) => {
        if (item.product.id !== productId || item.size !== size) {
          return item;
        }
        const maxStock = maxOnlineStockFor(item.product, size);
        if (maxStock <= 0) {
          stockWarning = `Size ${size} is out of stock.`;
          return { ...item, quantity: 1 };
        }
        if (quantity > maxStock) {
          stockWarning = `Only ${maxStock} in stock for size ${size}.`;
          return { ...item, quantity: maxStock };
        }
        return { ...item, quantity };
      });
      if (stockWarning) {
        window.setTimeout(() => window.alert(stockWarning), 0);
      }
      return next;
    });
  };

  const handleRemoveFromCart = (productId: string, size: SizeOption) => {
    setCart((prev) =>
      prev.filter((item) => !(item.product.id === productId && item.size === size))
    );
  };

  const toggleFavourite = (productId: string) => {
    setFavourites((prev) =>
      prev.includes(productId) ? prev.filter((id) => id !== productId) : [...prev, productId]
    );
  };

  // Wishlist Products (All products marked as favourites)
  const wishlistProducts = useMemo(
    () => products.filter((p) => favourites.includes(p.id)),
    [products, favourites]
  );

  const handleAddAllWishlistToCart = () => {
    if (wishlistProducts.length === 0) return;
    setCart((prev) => {
      const updated = [...prev];
      wishlistProducts.forEach((product) => {
        const defaultSize: SizeOption = product.availableSizes.includes('L')
          ? 'L'
          : product.availableSizes[0] || 'M';
        const existingIndex = updated.findIndex(
          (i) => i.product.id === product.id && i.size === defaultSize
        );
        if (existingIndex > -1) {
          updated[existingIndex] = {
            ...updated[existingIndex],
            quantity: updated[existingIndex].quantity + 1,
          };
        } else {
          updated.push({ product, size: defaultSize, quantity: 1 });
        }
      });
      return updated;
    });
    navigateTo('cart');
  };

  // Complementary & Recommended products for PDP (Page 3)
  const completeTheLookProducts = useMemo(() => {
    if (!selectedProduct) return [];
    return products
      .filter((p) => p.id !== selectedProduct.id && p.category === selectedProduct.category)
      .slice(0, 3);
  }, [products, selectedProduct]);

  const youMayAlsoLikeProducts = useMemo(() => {
    if (!selectedProduct) return [];
    return products.filter((p) => p.id !== selectedProduct.id);
  }, [products, selectedProduct]);

  const visibleRecommended = useMemo(() => {
    const list = youMayAlsoLikeProducts;
    if (list.length === 0) return [];
    const start = recommendCarouselOffset % list.length;
    const doubled = [...list, ...list];
    return doubled.slice(start, start + 4);
  }, [youMayAlsoLikeProducts, recommendCarouselOffset]);

  const handlePlaceWhatsAppOrder = async (e: React.FormEvent) => {
    e.preventDefault();
    if (cart.length === 0 || orderSubmitting) return;

    if (!isValidPhone(customerDetails.phone)) {
      setOrderError(PHONE_ERROR);
      return;
    }

    const missingNumericId = cart.some((item) => item.product.numericId == null);
    if (missingNumericId) {
      setOrderError('Some cart items are missing product IDs. Refresh the catalog and try again.');
      return;
    }

    setOrderSubmitting(true);
    setOrderError(null);
    try {
      const cartSnapshot = [...cart];
      const order = await placeOrder({
        first_name: customerDetails.firstName,
        last_name: customerDetails.lastName,
        email: customerDetails.email,
        phone: sanitizePhoneInput(customerDetails.phone),
        address: customerDetails.address,
        city: customerDetails.city,
        items: cartSnapshot.map((item) => ({
          product_id: item.product.numericId as number,
          size: item.size,
          quantity: item.quantity,
        })),
      });

      const lineRows = cartSnapshot.map((item) => {
        const lineTotal = item.product.price * item.quantity;
        return `• ${item.product.name} | Size ${item.size} | Qty ${item.quantity} | ${formatLKR(lineTotal)}`;
      });

      const waMessage = [
        'Heyraki WhatsApp Order',
        `Order #: ${order.order_number}`,
        '',
        `Name: ${customerDetails.firstName} ${customerDetails.lastName}`,
        `Phone: ${sanitizePhoneInput(customerDetails.phone)}`,
        `Email: ${customerDetails.email}`,
        `Address: ${customerDetails.address}`,
        `City: ${customerDetails.city}`,
        '',
        'Items:',
        ...lineRows,
        '',
        `Total: ${formatLKR(order.total)}`,
      ].join('\n');

      const opened = openWhatsApp(waMessage);
      if (!opened) {
        window.alert(
          `Order ${order.order_number} was saved. Set NEXT_PUBLIC_WHATSAPP_NUMBER to open WhatsApp with order details.`
        );
      }

      setCompletedReceipt({
        orderId: order.order_number,
        paymentId: order.order_number,
        amount: order.total,
        customer: { ...customerDetails },
        paymentMethod: 'WhatsApp Order',
        paidAt: new Date().toLocaleString(),
        itemCount: cartSnapshot.reduce((acc, item) => acc + item.quantity, 0),
      });
      setCart([]);

      // COD (paused) — restore later:
      // paymentMethod: 'Cash on Delivery'
      // (previous handler: handlePlaceCodOrder)
    } catch (err) {
      setOrderError(err instanceof Error ? err.message : 'Failed to place order');
    } finally {
      setOrderSubmitting(false);
    }
  };

  const handleResetCustomer = () => {
    setCustomerDetails(EMPTY_CUSTOMER);
    setOrderError(null);
  };

  return (
    <div className="min-h-screen flex flex-col bg-[#FAF9F6] text-zinc-950">
      {(catalogLoading || catalogError) && (
        <div
          className={`px-4 sm:px-8 py-2 text-xs font-medium text-center ${
            catalogError
              ? 'bg-amber-100 text-amber-950 border-b border-amber-200'
              : 'bg-zinc-100 text-zinc-700 border-b border-zinc-200'
          }`}
        >
          {catalogError
            ? `Catalog unavailable: ${catalogError}. Showing empty shop until the API is reachable.`
            : 'Loading catalog from Heyraki API…'}
        </div>
      )}

      {/* Top Utility Auth Bar */}
      <div className="bg-zinc-950 text-zinc-300 py-2 text-xs">
        <div className="w-full px-3 sm:px-4 flex items-center justify-between">
          <div
            className="flex items-center gap-2.5 font-mono text-[11px] text-zinc-400 min-h-[1.25rem]"
            style={
              catalogLoading && !contentBlocks['header.utility']
                ? undefined
                : blockStyle(contentBlocks, 'header.utility')
            }
            aria-busy={catalogLoading && !contentBlocks['header.utility']}
            dangerouslySetInnerHTML={{
              __html:
                catalogLoading && !contentBlocks['header.utility']
                  ? '&nbsp;'
                  : blockBody(
                      contentBlocks,
                      'header.utility',
                      'LKR (Rs.) · Free Islandwide Express Shipping · 280 GSM Heavyweight Cotton Archive'
                    ),
            }}
          />
          <div className="flex items-center gap-4 text-[11px]">
            {member ? (
              <>
                <span className="text-zinc-200 font-medium flex items-center gap-1.5">
                  <UserCheck className="w-3.5 h-3.5 text-emerald-400" />
                  <span>{member.name}</span>
                </span>
                <button
                  onClick={openMemberAccount}
                  className="text-zinc-300 hover:text-white font-medium transition-colors cursor-pointer"
                >
                  Account
                </button>
                <button
                  onClick={() => void loadMemberOrders()}
                  className="text-zinc-300 hover:text-white font-medium transition-colors cursor-pointer"
                >
                  My Orders
                </button>
                <button
                  onClick={() => void handleMemberLogout()}
                  className="text-zinc-300 hover:text-white font-medium transition-colors cursor-pointer"
                >
                  Sign out
                </button>
              </>
            ) : (
              <>
                <button
                  onClick={() => openAuthModal('register')}
                  className="text-zinc-300 hover:text-white font-medium transition-colors cursor-pointer"
                >
                  Sign up
                </button>
                <button
                  onClick={() => openAuthModal('login')}
                  className="text-zinc-300 hover:text-white font-medium transition-colors cursor-pointer"
                >
                  Log in
                </button>
              </>
            )}
          </div>
        </div>
      </div>

      {/* Primary Header (Strict 3-Zone Top Bar Contract) */}
      <header className="sticky top-0 z-30 bg-white/90 backdrop-blur-xl border-b border-zinc-200/80">
        <div className="w-full px-3 sm:px-4 h-18 flex items-center justify-between gap-8">
          {/* Zone 1: Brand Wordmark */}
          <button
            onClick={() => navigateTo('home')}
            className="font-['Barlow_Condensed'] italic font-extrabold text-3xl sm:text-4xl tracking-tight text-zinc-950 whitespace-nowrap shrink-0 cursor-pointer"
          >
            heyraki
          </button>

          {/* Zone 2: Clean Single-Line Nav Links */}
          <nav className="hidden md:flex items-center gap-8 text-sm font-medium text-zinc-600">
            <button
              onClick={() => navigateTo('home')}
              className={`py-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                activeView === 'home'
                  ? 'text-zinc-950 font-bold border-b-2 border-zinc-950'
                  : 'hover:text-zinc-950'
              }`}
            >
              Home
            </button>
            <button
              onClick={() => {
                resetCatalogFilters();
                navigateTo('shop');
              }}
              className={`py-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                activeView === 'shop' || activeView === 'pdp'
                  ? 'text-zinc-950 font-bold border-b-2 border-zinc-950'
                  : 'hover:text-zinc-950'
              }`}
            >
              Shop
            </button>
            <button
              onClick={() => navigateTo('teamwear')}
              className={`py-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                activeView === 'teamwear' || activeView === 'teamwearPdp'
                  ? 'text-zinc-950 font-bold border-b-2 border-zinc-950'
                  : 'hover:text-zinc-950'
              }`}
            >
              Teamwear
            </button>
            <button
              onClick={() => navigateTo('teamwearCatalog')}
              className={`py-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                activeView === 'teamwearCatalog'
                  ? 'text-zinc-950 font-bold border-b-2 border-zinc-950'
                  : 'hover:text-zinc-950'
              }`}
            >
              Teamwear Catalog
            </button>
            <button
              onClick={() => navigateTo('about')}
              className={`py-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                activeView === 'about'
                  ? 'text-zinc-950 font-bold border-b-2 border-zinc-950'
                  : 'hover:text-zinc-950'
              }`}
            >
              About Us
            </button>
            <button
              onClick={() => navigateTo('contact')}
              className={`py-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer ${
                activeView === 'contact'
                  ? 'text-zinc-950 font-bold border-b-2 border-zinc-950'
                  : 'hover:text-zinc-950'
              }`}
            >
              Contact Us
            </button>
          </nav>

          {/* Zone 3: Action Controls */}
          <div className="flex items-center gap-2.5 sm:gap-3 shrink-0">
            <button
              onClick={() => setSearchOpen(!searchOpen)}
              className="w-10 h-10 rounded-xl border border-zinc-200/90 hover:border-zinc-900 bg-zinc-50/70 hover:bg-white flex items-center justify-center text-zinc-800 hover:text-zinc-950 transition-all cursor-pointer"
              aria-label="Search catalog"
            >
              <Search className="w-4 h-4 stroke-[2]" />
            </button>

            <button
              onClick={() => navigateTo('wishlist')}
              className={`relative h-10 px-3.5 rounded-xl border transition-all flex items-center gap-2 cursor-pointer whitespace-nowrap shrink-0 ${
                activeView === 'wishlist'
                  ? 'bg-zinc-950 text-white border-zinc-950 shadow-sm'
                  : 'border-zinc-200/90 hover:border-zinc-900 bg-zinc-50/70 hover:bg-white text-zinc-800 hover:text-zinc-950'
              }`}
              aria-label="View wishlist"
            >
              <Heart
                className={`w-4 h-4 stroke-[2] ${
                  favourites.length > 0 ? 'fill-[#E11D48] text-[#E11D48]' : ''
                }`}
              />
              <span className="text-xs font-bold hidden sm:inline">Wishlist</span>
              <span
                className={`px-1.5 py-0.5 rounded-md text-[11px] font-mono font-bold tabular-nums ${
                  activeView === 'wishlist'
                    ? 'bg-white/15 text-white'
                    : 'bg-zinc-200/80 text-zinc-900'
                }`}
              >
                {favourites.length}
              </span>
            </button>

            <button
              onClick={() => navigateTo('cart')}
              className={`relative h-10 px-4 rounded-xl border transition-all flex items-center gap-2 cursor-pointer whitespace-nowrap shrink-0 ${
                activeView === 'cart'
                  ? 'bg-zinc-950 text-white border-zinc-950 shadow-sm'
                  : 'bg-zinc-950 text-white border-zinc-950 hover:bg-zinc-800'
              }`}
              aria-label="View shopping cart"
            >
              <ShoppingBag className="w-4 h-4 stroke-[2]" />
              <span className="text-xs font-bold hidden sm:inline">Bag</span>
              <span className="px-1.5 py-0.5 rounded-md bg-white/15 text-[11px] font-mono font-bold tabular-nums">
                {totalCartItems}
              </span>
            </button>

            <button
              onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
              className="md:hidden w-10 h-10 rounded-xl border border-zinc-200 flex items-center justify-center text-zinc-900 hover:bg-zinc-100 cursor-pointer"
              aria-label="Toggle navigation menu"
            >
              {mobileMenuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
            </button>
          </div>
        </div>

        {/* Expandable Search Bar */}
        {searchOpen && (
          <div className="border-t border-zinc-200 bg-white px-4 sm:px-8 py-3">
            <div className="max-w-2xl mx-auto flex items-center gap-3">
              <Search className="w-4 h-4 text-zinc-400 shrink-0" />
              <input
                type="text"
                value={searchQuery}
                onChange={(e) => {
                  setSearchQuery(e.target.value);
                  if (activeView !== 'shop') setActiveView('shop');
                }}
                placeholder="Search 280 GSM oversized tees, acid-wash t-shirts, gym shirts..."
                className="w-full text-sm bg-transparent focus:outline-none text-zinc-900"
                autoFocus
              />
              {searchQuery && (
                <button
                  onClick={() => setSearchQuery('')}
                  className="text-xs text-zinc-500 hover:text-zinc-900"
                >
                  Clear
                </button>
              )}
              <button
                onClick={() => setSearchOpen(false)}
                className="p-1 text-zinc-500 hover:text-zinc-900"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
          </div>
        )}

        {/* Mobile Drawer Navigation */}
        {mobileMenuOpen && (
          <div className="md:hidden border-t border-zinc-200 bg-white px-6 py-4 space-y-3">
            <div className="flex flex-col space-y-2 text-base font-semibold">
              <button
                onClick={() => navigateTo('home')}
                className="text-left py-2 border-b border-zinc-100"
              >
                Home
              </button>
              <button
                onClick={() => {
                  resetCatalogFilters();
                  navigateTo('shop');
                }}
                className="text-left py-2 border-b border-zinc-100"
              >
                Shop T-Shirts & Catalog
              </button>
              <button
                onClick={() => navigateTo('teamwear')}
                className="text-left py-2 border-b border-zinc-100"
              >
                Teamwear & Event T-Shirts
              </button>
              <button
                onClick={() => navigateTo('teamwearCatalog')}
                className="text-left py-2 border-b border-zinc-100"
              >
                Teamwear Catalog
              </button>
              <button
                onClick={() => navigateTo('about')}
                className="text-left py-2 border-b border-zinc-100"
              >
                About Us
              </button>
              <button
                onClick={() => navigateTo('contact')}
                className="text-left py-2 border-b border-zinc-100"
              >
                Contact Us
              </button>
              <button
                onClick={() => navigateTo('wishlist')}
                className="text-left py-2 border-b border-zinc-100 flex items-center justify-between"
              >
                <span>Wishlist</span>
                <span className="font-mono text-xs font-bold text-[#E11D48]">
                  {favourites.length} saved
                </span>
              </button>
              <button
                onClick={() => navigateTo('cart')}
                className="text-left py-2 font-bold text-[#E11D48]"
              >
                Your Cart ({totalCartItems} items)
              </button>
            </div>
          </div>
        )}
      </header>

      {/* Announcement strip — only when an active announcement banner exists in Admin */}
      {announcementBanner && (
        <div className="bg-[#EFECE6] border-b border-zinc-200/80 py-2 px-4 text-center text-xs text-zinc-800">
          <span>{announcementBanner.title} </span>
          {(announcementBanner.cta_label || announcementBanner.cta_url) && (
            <button
              type="button"
              onClick={() => {
                const url = announcementBanner.cta_url?.trim();
                if (url?.startsWith('http://') || url?.startsWith('https://')) {
                  window.open(url, '_blank', 'noopener,noreferrer');
                  return;
                }
                openShopWithFilter({
                  category: 'Tops',
                  subcategory: 'T-Shirts',
                });
              }}
              className="font-bold underline hover:text-[#E11D48] transition-colors cursor-pointer"
            >
              {announcementBanner.cta_label || 'see more'}
            </button>
          )}
        </div>
      )}

      {/* ===================================================================== */}
      {/* VIEW 1: HOME PAGE (Matches Page 1 of the PDF Wireframe)               */}
      {/* ===================================================================== */}
      {activeView === 'home' && (
        <main className="flex-1">
          <HeroBannerSlider
            banners={heroBanners}
            loading={catalogLoading}
            onShopFallback={() => openShopWithFilter({ subcategory: 'T-Shirts' })}
          />

          {/* Section 2: Latest Drops — copy/images from Laravel banners + products */}
          <section
            id="latest-drops"
            className="max-w-[1380px] mx-auto px-4 sm:px-8 py-14 sm:py-16 border-t border-zinc-200/80"
          >
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-stretch">
              <div className="lg:col-span-3 bg-white rounded-2xl border border-zinc-200/90 p-6 sm:p-7 flex flex-col justify-between space-y-6 shadow-[0_8px_24px_rgba(15,15,20,0.03)]">
                <div className="space-y-3">
                  <p
                    className="text-[11px] font-mono uppercase tracking-[0.22em] text-zinc-500"
                    style={blockStyle(contentBlocks, 'home.drops_eyebrow')}
                  >
                    {blockBody(contentBlocks, 'home.drops_eyebrow', '01. LIMITED RELEASE')}
                  </p>
                  <h2
                    className="text-2xl sm:text-3xl font-extrabold tracking-tight text-zinc-950"
                    style={blockStyle(contentBlocks, 'home.drops_title')}
                  >
                    {secondaryBanner?.title ||
                      blockBody(contentBlocks, 'home.drops_title', 'Explore The Latest Drops')}
                  </h2>
                  <p className="text-xs font-mono text-zinc-700 font-semibold pt-1">
                    {secondaryBanner?.subtitle || '280 GSM Signature Tee Series'}
                  </p>
                  <p className="text-xs sm:text-sm text-zinc-600 leading-relaxed">
                    {secondaryBanner?.body ||
                      'Crafted in small-batch runs using high-density 280 GSM combed ring-spun cotton and thick 1.2-inch ribbed crew collars that never lose tension.'}
                  </p>
                  {secondaryBanner?.image_url && (
                    <div className="rounded-xl overflow-hidden border border-zinc-100 aspect-[16/10] bg-[#F3F0EA]">
                      {/* eslint-disable-next-line @next/next/no-img-element */}
                      <img
                        src={secondaryBanner.image_url}
                        alt={secondaryBanner.title}
                        className="w-full h-full object-cover"
                      />
                    </div>
                  )}
                </div>

                <div className="pt-4 border-t border-zinc-100">
                  <button
                    onClick={() => {
                      if (secondaryBanner?.cta_url?.startsWith('http')) {
                        window.location.href = secondaryBanner.cta_url;
                        return;
                      }
                      openShopWithFilter({ subcategory: 'T-Shirts' });
                    }}
                    className="w-full py-3 px-6 rounded-xl bg-zinc-950 text-white text-xs font-bold hover:bg-zinc-800 transition-colors flex items-center justify-center gap-2 whitespace-nowrap shrink-0 cursor-pointer"
                  >
                    <span>{secondaryBanner?.cta_label || 'Explore All Drops'}</span>
                    <ArrowRight className="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              <div className="lg:col-span-9 grid grid-cols-1 sm:grid-cols-3 gap-6">
                {latestDrops.map((drop, idx) => (
                  <motion.div
                    key={drop.id}
                    initial={{ opacity: 0, y: 22 }}
                    whileInView={{ opacity: 1, y: 0 }}
                    viewport={{ once: true, amount: 0.2 }}
                    transition={{ delay: idx * 0.08, duration: 0.45 }}
                    whileHover={{ y: -6 }}
                    className="group flex flex-col bg-white rounded-2xl border border-zinc-200/90 hover:border-zinc-900 overflow-hidden shadow-[0_8px_24px_rgba(15,15,20,0.04)] hover:shadow-[0_24px_48px_rgba(15,15,20,0.12)] transition-all duration-300"
                  >
                    <div
                      onClick={() => openProductDetail(drop.product)}
                      className="aspect-[4/5] w-full bg-[#F3F0EA] overflow-hidden cursor-pointer relative border-b border-zinc-100"
                    >
                      <ProductMedia product={drop.product} view="front" />
                    </div>

                    <div className="p-4 sm:p-5 flex-1 flex flex-col justify-between space-y-3">
                      <div className="space-y-1">
                        <div className="flex items-center justify-between text-[11px] font-mono text-zinc-500">
                          <span className="uppercase tracking-wider">{drop.tag} EDITION</span>
                          <span>{drop.product.brandName || 'HEYRAKI'}</span>
                        </div>
                        <button
                          type="button"
                          onClick={() => openProductDetail(drop.product)}
                          className="text-left text-sm sm:text-base font-bold text-zinc-950 truncate w-full hover:text-[#E11D48]"
                        >
                          {drop.title}
                        </button>
                        <p className="text-xs text-zinc-500 line-clamp-2">{drop.description}</p>
                      </div>

                      <div className="pt-3 border-t border-zinc-100 flex items-center justify-between text-xs">
                        <span className="font-mono text-[11px] text-zinc-500">{drop.subtitle}</span>
                        <button
                          onClick={() =>
                            openShopWithFilter({
                              dropId: drop.product.dropId || drop.id,
                            })
                          }
                          className="font-bold text-zinc-950 group-hover:text-[#E11D48] flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap shrink-0"
                        >
                          <span>Shop Drop</span>
                          <ArrowRight className="w-3.5 h-3.5" />
                        </button>
                      </div>
                    </div>
                  </motion.div>
                ))}
              </div>
            </div>
          </section>

          {/* Section 3: Professional Clean & Modern Featured T-Shirt Collection */}
          <section className="max-w-[1380px] mx-auto px-4 sm:px-8 py-16 sm:py-20 border-t border-zinc-200/80">
            {/* Editorial Header & Interactive Segmented Filter Bar */}
            <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-6 pb-8 mb-10 border-b border-zinc-200/80">
              <div className="space-y-2 max-w-xl">
                <p
                  className="text-[11px] font-mono uppercase tracking-[0.22em] text-zinc-500"
                  style={blockStyle(contentBlocks, 'home.featured_eyebrow')}
                >
                  {blockBody(
                    contentBlocks,
                    'home.featured_eyebrow',
                    '02. CURATED T-SHIRT ARCHIVE · COLOMBO STUDIO'
                  )}
                </p>
                <h2
                  className="text-2xl sm:text-4xl font-extrabold tracking-tight text-zinc-950"
                  style={{
                    textWrap: 'balance',
                    ...blockStyle(contentBlocks, 'home.featured_title'),
                  }}
                >
                  {blockBody(
                    contentBlocks,
                    'home.featured_title',
                    'Signature Heavyweight & Kinetic Tees'
                  )}
                </h2>
                <p
                  className="text-xs sm:text-sm text-zinc-600 leading-relaxed"
                  style={blockStyle(contentBlocks, 'home.featured_body')}
                >
                  {blockBody(
                    contentBlocks,
                    'home.featured_body',
                    'Precision-cut from 280 GSM combed single-jersey cotton and breathable 175 GSM AeroMesh. Hover any garment to inspect in 3D or flip 180° between front and back prints.'
                  )}
                </p>
              </div>

              {/* Clean Segmented Filter Tabs + View All CTA */}
              <div className="flex flex-wrap items-center justify-between lg:justify-end gap-4">
                <div
                  role="tablist"
                  aria-label="Filter featured T-shirts"
                  className="inline-flex flex-wrap items-center gap-1 p-1 bg-[#EFECE6] border border-zinc-200/90 rounded-xl"
                >
                  {[
                    { id: 'ALL', label: 'All Tees' },
                    ...catalogTags.map((tag) => ({
                      id: tag.name,
                      label: tag.name,
                    })),
                  ].map((tab) => {
                    const active = homeTeeTab === tab.id;
                    return (
                      <button
                        key={tab.id}
                        role="tab"
                        aria-selected={active}
                        onClick={() => setHomeTeeTab(tab.id)}
                        className={`px-3.5 py-2 text-xs font-semibold rounded-lg transition-all whitespace-nowrap shrink-0 cursor-pointer ${
                          active
                            ? 'bg-zinc-950 text-white shadow-xs'
                            : 'text-zinc-600 hover:text-zinc-950'
                        }`}
                      >
                        {tab.label}
                      </button>
                    );
                  })}
                </div>

                <button
                  onClick={() => openShopWithFilter({ subcategory: 'T-Shirts' })}
                  className="px-5 py-2.5 rounded-xl border border-zinc-300 bg-white hover:border-zinc-950 text-xs font-bold text-zinc-950 transition-colors flex items-center gap-2 whitespace-nowrap shrink-0 cursor-pointer"
                >
                  <span>Full Catalog</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              </div>
            </div>

            {featuredBanners.length > 0 && (
              <div className="mb-10 relative left-1/2 right-1/2 -ml-[50vw] -mr-[50vw] w-screen px-3 sm:px-4">
                <HeroBannerSlider
                  banners={featuredBanners}
                  variant="section"
                  onShopFallback={() => openShopWithFilter({ subcategory: 'T-Shirts' })}
                />
              </div>
            )}

            {/* Clean Modern 4-Column Architectural Product Grid */}
            <AnimatePresence mode="popLayout">
              <motion.div
                layout
                className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-7"
              >
                {products.filter((p) => {
                  const isTee =
                    p.subcategory === 'T-Shirts' ||
                    p.subcategory === 'Shirts' ||
                    p.subcategory === 'Gym Tees';
                  if (!isTee) return false;
                  if (homeTeeTab === 'ALL') return true;
                  return p.tag === homeTeeTab;
                })
                  .slice(0, 8)
                  .map((product, idx) => {
                    const isFav = favourites.includes(product.id);
                    const defaultQuickSize: SizeOption = product.availableSizes.includes('L')
                      ? 'L'
                      : product.availableSizes[0] || 'M';

                    return (
                      <motion.article
                        layout
                        key={product.id}
                        initial={{ opacity: 0, y: 18 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, scale: 0.96 }}
                        transition={{
                          delay: idx * 0.04,
                          duration: 0.35,
                          ease: [0.16, 1, 0.3, 1],
                        }}
                        whileHover={{ y: -6 }}
                        className="group flex flex-col bg-white rounded-2xl border border-zinc-200/90 hover:border-zinc-900 overflow-hidden shadow-[0_8px_24px_rgba(15,15,20,0.04)] hover:shadow-[0_24px_48px_rgba(15,15,20,0.12)] transition-all duration-300"
                      >
                        {/* Top product media viewport */}
                        <div
                          onClick={() => openProductDetail(product)}
                          className="aspect-[4/5] w-full bg-[#F3F0EA] overflow-hidden relative cursor-pointer border-b border-zinc-100"
                        >
                          <ProductMedia product={product} view="front" />

                          {/* Floating Quick-Action Dock on Hover */}
                          <div className="absolute inset-x-3 bottom-3 z-20 translate-y-3 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition-all duration-200 flex items-center gap-2">
                            <button
                              type="button"
                              onClick={(e) => {
                                e.stopPropagation();
                                handleAddToCart(product, defaultQuickSize);
                              }}
                              className="flex-1 py-2.5 px-3.5 rounded-xl bg-zinc-950/95 hover:bg-zinc-800 text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-lg cursor-pointer whitespace-nowrap shrink-0"
                            >
                              <ShoppingBag className="w-3.5 h-3.5" />
                              <span>Quick Add ({defaultQuickSize})</span>
                            </button>

                            <button
                              type="button"
                              onClick={(e) => {
                                e.stopPropagation();
                                toggleFavourite(product.id);
                              }}
                              aria-label="Save to favourites"
                              className="w-9 h-9 rounded-xl bg-white/95 hover:bg-white text-zinc-900 border border-zinc-200 flex items-center justify-center shadow-lg cursor-pointer shrink-0"
                            >
                              <Heart
                                className={`w-4 h-4 ${
                                  isFav ? 'fill-[#E11D48] text-[#E11D48]' : 'text-zinc-800'
                                }`}
                              />
                            </button>
                          </div>
                        </div>

                        {/* Clean Architectural Card Footer */}
                        <div className="p-4 sm:p-5 flex-1 flex flex-col justify-between space-y-3">
                          <div className="space-y-1">
                            {/* Unboxed Metadata Row */}
                            <div className="flex items-center justify-between text-[11px] font-mono text-zinc-500">
                              <span className="uppercase tracking-wider">
                                {product.tag} · {product.gsm}
                              </span>
                              <span>{product.fit}</span>
                            </div>

                            {/* Product Title */}
                            <button
                              type="button"
                              onClick={() => openProductDetail(product)}
                              className="text-left text-sm sm:text-[15px] font-bold text-zinc-950 group-hover:text-[#E11D48] transition-colors line-clamp-1 cursor-pointer"
                            >
                              {product.name}
                            </button>

                            <p className="text-xs text-zinc-500">
                              {product.colorName} · Sizes {product.availableSizes[0]}–
                              {product.availableSizes[product.availableSizes.length - 1]}
                            </p>
                          </div>

                          {/* Price & Inspect Link Row */}
                          <div className="pt-3 border-t border-zinc-100 flex items-center justify-between gap-2">
                            <span className="text-sm sm:text-base font-extrabold font-mono tabular-nums text-zinc-950">
                              {formatLKR(product.price)}
                            </span>

                            <button
                              type="button"
                              onClick={() => openProductDetail(product)}
                              className="text-xs font-bold text-zinc-700 hover:text-zinc-950 flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap shrink-0"
                            >
                              <span>Inspect 3D</span>
                              <ArrowRight className="w-3.5 h-3.5" />
                            </button>
                          </div>
                        </div>
                      </motion.article>
                    );
                  })}
              </motion.div>
            </AnimatePresence>
          </section>
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW 2: SHOP / MOBILE-RESPONSIVE PRODUCT CATALOG (Matches Page 2 PDF) */}
      {/* ===================================================================== */}
      {activeView === 'shop' && (
        <main className="flex-1 max-w-[1380px] w-full mx-auto px-4 sm:px-8 py-8">
          {/* Interactive Breadcrumb Bar (Matches Page 2: Back | Men | Streetwear | Shirts) */}
          <div className="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-zinc-200">
            <nav aria-label="Breadcrumb" className="flex items-center gap-3 text-xs sm:text-sm">
              <button
                onClick={() => navigateTo(previousView === 'shop' ? 'home' : previousView)}
                className="font-bold underline text-zinc-950 hover:text-[#E11D48] cursor-pointer"
              >
                Back
              </button>
              <span className="text-zinc-400">·</span>
              <button
                onClick={() => {
                  setSelectedSubcategory('All');
                }}
                className={`font-semibold underline cursor-pointer ${
                  selectedCategory !== 'All' ? 'text-zinc-950' : 'text-zinc-600'
                }`}
              >
                {selectedCategory === 'All' ? 'All Categories' : selectedCategory}
              </button>
              {selectedSubcategory !== 'All' && (
                <>
                  <span className="text-zinc-400">·</span>
                  <span className="text-zinc-700 font-medium">{selectedSubcategory}</span>
                </>
              )}
              {selectedSeriesId !== 'All' && (
                <>
                  <span className="text-zinc-400">·</span>
                  <span className="text-zinc-900 font-bold">
                    {TEE_FIT_SERIES.find((s) => s.id === selectedSeriesId)?.seriesName}
                  </span>
                </>
              )}
            </nav>

            {/* Right Controls: Mobile Filter Button, Sort Selector, Active Count */}
            <div className="flex items-center gap-3">
              <button
                onClick={() => setMobileFilterOpen(true)}
                className="lg:hidden px-3.5 py-2 text-xs font-bold rounded-xl border border-zinc-200 bg-white hover:border-zinc-900 flex items-center gap-2 shadow-2xs cursor-pointer"
              >
                <SlidersHorizontal className="w-3.5 h-3.5" />
                <span>Categories & Filters</span>
              </button>

              <span className="text-xs text-zinc-500 font-mono hidden sm:inline">
                {filteredProducts.length} Products
              </span>

              <select
                value={sortBy}
                onChange={(e) =>
                  setSortBy(e.target.value as 'featured' | 'price-asc' | 'price-desc')
                }
                className="px-3.5 py-2 text-xs font-semibold rounded-xl bg-white border border-zinc-200/90 text-zinc-900 shadow-2xs focus:outline-none focus:border-zinc-900 cursor-pointer"
                aria-label="Sort products"
              >
                <option value="featured">Sort: Featured Drops</option>
                <option value="price-asc">Price: Low to High (Rs.)</option>
                <option value="price-desc">Price: High to Low (Rs.)</option>
              </select>
            </div>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 pt-8">
            {/* Left Sidebar Taxonomy (Modern Architectural Filter Panel) */}
            <aside className="hidden lg:block lg:col-span-2">
              <div className="bg-white rounded-2xl border border-zinc-200/90 p-5 shadow-[0_8px_24px_rgba(15,15,20,0.03)] sticky top-24">
                <button
                  onClick={resetCatalogFilters}
                  className={`text-xs font-bold uppercase tracking-wider mb-4 block cursor-pointer ${
                    selectedCategory === 'All' &&
                    selectedSubcategory === 'All' &&
                    selectedSeriesId === 'All'
                      ? 'text-[#E11D48] underline'
                      : 'text-zinc-900 hover:underline'
                  }`}
                >
                  All Collections ({products.length})
                </button>

                {sidebarTaxonomy.map((category) => (
                  <div key={category.slug || category.name} className="mb-7">
                    <button
                      onClick={() => {
                        setSelectedCategory(category.name);
                        setSelectedSubcategory('All');
                        setSelectedSeriesId('All');
                        setSelectedDropId('All');
                      }}
                      className={`text-sm font-extrabold mb-2.5 block cursor-pointer ${
                        selectedCategory === category.name && selectedSubcategory === 'All'
                          ? 'text-zinc-950 underline'
                          : 'text-zinc-900 hover:text-zinc-950'
                      }`}
                    >
                      {category.name}
                    </button>

                    <ul className="space-y-1.5 pl-2 border-l border-zinc-200">
                      {category.subcategories.map((sub) => {
                        const isActive =
                          selectedCategory === category.name && selectedSubcategory === sub;
                        return (
                          <li key={`${category.slug || category.name}-${sub}`}>
                            <button
                              onClick={() => {
                                setSelectedCategory(category.name);
                                setSelectedSubcategory(sub);
                                setSelectedSeriesId('All');
                                setSelectedDropId('All');
                              }}
                              className={`text-xs transition-colors cursor-pointer ${
                                isActive
                                  ? 'font-bold text-zinc-950 underline'
                                  : 'text-zinc-600 hover:text-zinc-950'
                              }`}
                            >
                              {sub}
                            </button>
                          </li>
                        );
                      })}
                    </ul>
                  </div>
                ))}

                {/* Size Filter */}
                <div className="pt-5 mt-5 border-t border-zinc-200">
                  <div className="flex items-center justify-between mb-2">
                    <span className="text-xs font-bold text-zinc-900">Filter by Size</span>
                    {selectedSizeFilter !== 'All' && (
                      <button
                        onClick={() => setSelectedSizeFilter('All')}
                        className="text-[11px] text-zinc-500 underline"
                      >
                        Reset
                      </button>
                    )}
                  </div>
                  <div className="grid grid-cols-3 gap-1.5">
                    {ALL_SIZES.map((sz) => (
                      <button
                        key={sz}
                        onClick={() =>
                          setSelectedSizeFilter(selectedSizeFilter === sz ? 'All' : sz)
                        }
                        className={`py-1.5 text-xs font-mono rounded-lg border transition-colors cursor-pointer ${
                          selectedSizeFilter === sz
                            ? 'bg-zinc-950 text-white border-zinc-950 font-bold'
                            : 'bg-zinc-50 text-zinc-700 border-zinc-200 hover:border-zinc-900'
                        }`}
                      >
                        {sz}
                      </button>
                    ))}
                  </div>
                </div>
              </div>
            </aside>

            {/* Mobile Slide-Over Category & Filter Drawer */}
            {mobileFilterOpen && (
              <div className="fixed inset-0 z-50 lg:hidden flex">
                <div
                  className="fixed inset-0 bg-black/60"
                  onClick={() => setMobileFilterOpen(false)}
                />
                <div className="relative w-80 max-w-[85vw] bg-white h-full overflow-y-auto p-6 z-10 space-y-6">
                  <div className="flex items-center justify-between pb-4 border-b border-zinc-200">
                    <span className="font-extrabold text-base">Catalog Categories</span>
                    <button
                      onClick={() => setMobileFilterOpen(false)}
                      className="p-1 text-zinc-600"
                    >
                      <X className="w-5 h-5" />
                    </button>
                  </div>

                  <button
                    onClick={() => {
                      resetCatalogFilters();
                      setMobileFilterOpen(false);
                    }}
                    className="w-full py-2 px-3 bg-zinc-100 text-xs font-bold text-left"
                  >
                    Show All Products ({products.length})
                  </button>

                  {sidebarTaxonomy.map((category) => (
                    <div key={category.slug || category.name} className="space-y-3">
                      <button
                        type="button"
                        onClick={() => {
                          setSelectedCategory(category.name);
                          setSelectedSubcategory('All');
                          setSelectedSeriesId('All');
                          setSelectedDropId('All');
                          setMobileFilterOpen(false);
                        }}
                        className={`font-extrabold text-sm text-left cursor-pointer ${
                          selectedCategory === category.name && selectedSubcategory === 'All'
                            ? 'text-zinc-950 underline'
                            : 'text-zinc-950 hover:underline'
                        }`}
                      >
                        {category.name}
                      </button>
                      <div className="pl-3 flex flex-wrap gap-1.5">
                        {category.subcategories.map((sub) => (
                          <button
                            key={`${category.slug || category.name}-${sub}`}
                            onClick={() => {
                              setSelectedCategory(category.name);
                              setSelectedSubcategory(sub);
                              setSelectedSeriesId('All');
                              setSelectedDropId('All');
                              setMobileFilterOpen(false);
                            }}
                            className={`px-2.5 py-1 text-xs border ${
                              selectedCategory === category.name && selectedSubcategory === sub
                                ? 'bg-zinc-950 text-white border-zinc-950'
                                : 'bg-white text-zinc-700 border-zinc-300'
                            }`}
                          >
                            {sub}
                          </button>
                        ))}
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            )}

            {/* Right 4-Column Modern Product Grid */}
            <div className="lg:col-span-10">
              {filteredProducts.length === 0 ? (
                <div className="rounded-2xl border border-zinc-200 bg-white p-12 text-center space-y-4 shadow-xs">
                  <p className="text-base font-bold text-zinc-900">
                    No garments match the current filter combination.
                  </p>
                  <p className="text-xs text-zinc-600">
                    Try clearing one of your active category or size filters to see all available items.
                  </p>
                  <button
                    onClick={resetCatalogFilters}
                    className="px-6 py-2.5 bg-zinc-950 text-white text-xs font-bold rounded-xl cursor-pointer"
                  >
                    Reset Filters
                  </button>
                </div>
              ) : (
                <AnimatePresence mode="popLayout">
                  <motion.div
                    layout
                    className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-6"
                  >
                    {paginatedShopProducts.map((product, idx) => {
                      const isFav = favourites.includes(product.id);
                      const defaultQuickSize: SizeOption = product.availableSizes.includes('L')
                        ? 'L'
                        : product.availableSizes[0] || 'M';

                      return (
                        <motion.article
                          layout
                          key={product.id}
                          initial={{ opacity: 0, scale: 0.95, y: 16 }}
                          animate={{ opacity: 1, scale: 1, y: 0 }}
                          exit={{ opacity: 0, scale: 0.95 }}
                          transition={{
                            duration: 0.35,
                            delay: Math.min(idx * 0.03, 0.25),
                            ease: [0.16, 1, 0.3, 1],
                          }}
                          whileHover={{ y: -6 }}
                          className="group flex flex-col bg-white rounded-2xl border border-zinc-200/90 hover:border-zinc-900 overflow-hidden shadow-[0_8px_24px_rgba(15,15,20,0.04)] hover:shadow-[0_24px_48px_rgba(15,15,20,0.12)] transition-all duration-300"
                        >
                          {/* Product media container */}
                          <div
                            onClick={() => openProductDetail(product)}
                            className="aspect-[4/5] w-full bg-[#F3F0EA] overflow-hidden relative cursor-pointer border-b border-zinc-100"
                          >
                            <ProductMedia product={product} view="front" />

                            {/* Floating Quick-Add Action Dock */}
                            <div className="absolute inset-x-3 bottom-3 z-20 translate-y-3 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition-all duration-200 flex items-center gap-2">
                              <button
                                type="button"
                                onClick={(e) => {
                                  e.stopPropagation();
                                  handleAddToCart(product, defaultQuickSize);
                                }}
                                className="flex-1 py-2.5 px-3.5 rounded-xl bg-zinc-950/95 hover:bg-zinc-800 text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-lg cursor-pointer whitespace-nowrap shrink-0"
                              >
                                <ShoppingBag className="w-3.5 h-3.5" />
                                <span>Quick Add ({defaultQuickSize})</span>
                              </button>

                              <button
                                type="button"
                                onClick={(e) => {
                                  e.stopPropagation();
                                  toggleFavourite(product.id);
                                }}
                                aria-label="Save to favourites"
                                className="w-9 h-9 rounded-xl bg-white/95 hover:bg-white text-zinc-900 border border-zinc-200 flex items-center justify-center shadow-lg cursor-pointer shrink-0"
                              >
                                <Heart
                                  className={`w-4 h-4 ${
                                    isFav ? 'fill-[#E11D48] text-[#E11D48]' : 'text-zinc-800'
                                  }`}
                                />
                              </button>
                            </div>
                          </div>

                          {/* Card Details */}
                          <div className="p-4 flex-1 flex flex-col justify-between space-y-3">
                            <div className="space-y-1">
                              <div className="flex items-center justify-between text-[11px] font-mono text-zinc-500">
                                <span className="uppercase tracking-wider">
                                  {product.tag} · {product.gsm}
                                </span>
                                <span>{product.subcategory}</span>
                              </div>

                              <button
                                type="button"
                                onClick={() => openProductDetail(product)}
                                className="text-left text-sm font-bold text-zinc-950 group-hover:text-[#E11D48] transition-colors line-clamp-1 cursor-pointer"
                              >
                                {product.name}
                              </button>

                              <p className="text-xs text-zinc-500">
                                {product.colorName} · {product.fit}
                              </p>
                            </div>

                            <div className="pt-3 border-t border-zinc-100 flex items-center justify-between gap-2">
                              <span className="text-sm font-extrabold font-mono tabular-nums text-zinc-950">
                                {formatLKR(product.price)}
                              </span>

                              <button
                                type="button"
                                onClick={() => openProductDetail(product)}
                                className="text-xs font-bold text-zinc-700 hover:text-zinc-950 flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap shrink-0"
                              >
                                <span>Inspect 3D</span>
                                <ArrowRight className="w-3.5 h-3.5" />
                              </button>
                            </div>
                          </div>
                        </motion.article>
                      );
                    })}
                  </motion.div>
                </AnimatePresence>
              )}
              {filteredProducts.length > 0 ? (
                <div className="mt-8 space-y-3">
                  <p className="text-center text-xs text-zinc-500 font-mono">
                    Page {shopSafePage} of {shopTotalPages} · {filteredProducts.length} products
                  </p>
                  <PaginationControls
                    page={shopSafePage}
                    totalPages={shopTotalPages}
                    onPageChange={setShopPage}
                  />
                </div>
              ) : null}
            </div>
          </div>
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW 3: PRODUCT DETAIL PAGE (PDP) (Matches Page 3 of the PDF)         */}
      {/* ===================================================================== */}
      {activeView === 'pdp' && selectedProduct && (
        <main className="flex-1 max-w-[1380px] w-full mx-auto px-4 sm:px-8 py-8">
          {/* Breadcrumb Bar (Back | Category | Subcategory | Product Name) */}
          <nav
            aria-label="Breadcrumb"
            className="flex flex-wrap items-center gap-3 text-xs sm:text-sm pb-6"
          >
            <button
              onClick={() => navigateTo('shop')}
              className="font-bold underline text-zinc-950 hover:text-[#E11D48] cursor-pointer"
            >
              Back
            </button>
            <span className="text-zinc-400">·</span>
            <button
              onClick={() =>
                openShopWithFilter({
                  category: selectedProduct.category,
                })
              }
              className="font-semibold underline text-zinc-950 cursor-pointer"
            >
              {selectedProduct.category}
            </button>
            <span className="text-zinc-400">·</span>
            <button
              onClick={() =>
                openShopWithFilter({
                  category: selectedProduct.category,
                  subcategory: selectedProduct.subcategory,
                })
              }
              className="font-semibold underline text-zinc-950 cursor-pointer"
            >
              {selectedProduct.subcategory}
            </button>
            <span className="text-zinc-400">·</span>
            <span className="text-zinc-600 truncate max-w-[260px]">
              {selectedProduct.name}
            </span>
          </nav>

          {/* Top Contiguous Purchase Module (Modern 3D Dual Studio Frame Left + Details Card Right) */}
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            {/* Left 7 Columns: Main (fixed) + secondary (thumbnail-driven) + zoom */}
            <div className="lg:col-span-7">
              {(() => {
                const gallery = getProductGalleryUrls(selectedProduct);
                const hasGallery = gallery.length > 0;
                // Thumbnails = sub images only (skip main / index 0)
                const thumbIndices = hasGallery
                  ? gallery.map((_, i) => i).filter((i) => i > 0)
                  : [1, 2];
                const maxGalleryIndex = hasGallery
                  ? Math.max(gallery.length - 1, 0)
                  : 2;
                const safeSecondary = Math.min(
                  Math.max(pdpSecondaryIndex, thumbIndices.length > 0 ? 1 : 0),
                  maxGalleryIndex
                );
                const fallbackViews = ['front', 'back', 'detail'] as const;

                return (
                  <>
                    <div className="grid grid-cols-1 sm:grid-cols-2 rounded-2xl border border-zinc-200/90 bg-white overflow-hidden shadow-[0_12px_32px_rgba(15,15,20,0.05)]">
                      {/* Main image — always first / primary; thumbnails do not change it */}
                      <div className="relative aspect-[3/4] border-b sm:border-b-0 sm:border-r border-zinc-200/80 group">
                        <button
                          type="button"
                          className="absolute inset-0 z-[1] cursor-zoom-in"
                          onClick={() => {
                            setPdpZoomScaled(false);
                            setPdpZoomIndex(0);
                          }}
                          aria-label="Zoom main image"
                        />
                        <ProductMedia
                          product={selectedProduct}
                          imageIndex={hasGallery ? 0 : undefined}
                          view="front"
                        />
                        <span className="pointer-events-none absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-xl bg-white/95 border border-zinc-200 px-3 py-2 text-[11px] font-bold shadow-sm">
                          <ZoomIn className="w-3.5 h-3.5" />
                          Zoom
                        </span>
                      </div>
                      {/* Secondary — sub images via thumbnails */}
                      <div className="relative aspect-[3/4] group">
                        <button
                          type="button"
                          className="absolute inset-0 z-[1] cursor-zoom-in"
                          onClick={() => {
                            setPdpZoomScaled(false);
                            setPdpZoomIndex(safeSecondary);
                          }}
                          aria-label="Zoom selected image"
                        />
                        <ProductMedia
                          product={selectedProduct}
                          imageIndex={hasGallery ? safeSecondary : undefined}
                          view={fallbackViews[Math.min(safeSecondary, 2)]}
                        />
                        <span className="pointer-events-none absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-xl bg-white/95 border border-zinc-200 px-3 py-2 text-[11px] font-bold shadow-sm">
                          <ZoomIn className="w-3.5 h-3.5" />
                          Zoom
                        </span>
                      </div>
                    </div>

                    {/* Sub images only (main already shown above) */}
                    {thumbIndices.length > 0 && (
                      <div
                        className={`grid gap-3 sm:gap-4 mt-4 ${
                          thumbIndices.length <= 3
                            ? 'grid-cols-3 sm:w-3/5'
                            : thumbIndices.length === 4
                              ? 'grid-cols-4'
                              : 'grid-cols-4 sm:grid-cols-5'
                        }`}
                      >
                        {thumbIndices.map((idx) => (
                          <button
                            key={hasGallery ? gallery[idx] : `angle-${idx}`}
                            type="button"
                            onClick={() => setPdpSecondaryIndex(idx)}
                            className={`aspect-square bg-[#F3F0EA] rounded-xl overflow-hidden border transition-all cursor-pointer ${
                              safeSecondary === idx
                                ? 'border-zinc-950 ring-2 ring-zinc-950/15 shadow-sm'
                                : 'border-zinc-200/90 opacity-75 hover:opacity-100 hover:border-zinc-400'
                            }`}
                          >
                            <ProductMedia
                              product={selectedProduct}
                              imageIndex={hasGallery ? idx : undefined}
                              view={fallbackViews[Math.min(idx, 2)]}
                              showSpecTag={false}
                            />
                          </button>
                        ))}
                      </div>
                    )}
                  </>
                );
              })()}
            </div>

            {/* Right 5 Columns: Product Info, Sizes, Add to Cart, Favourite, Fabric & Store Availability */}
            <div className="lg:col-span-5 bg-white rounded-2xl border border-zinc-200/90 p-6 sm:p-8 shadow-[0_12px_32px_rgba(15,15,20,0.04)] space-y-6">
              <div>
                <p className="text-xs font-mono uppercase tracking-widest text-zinc-500 mb-1.5">
                  {selectedProduct.tag} · {selectedProduct.colorName} · {selectedProduct.fit}
                </p>
                <h1 className="text-2xl sm:text-3xl font-extrabold tracking-tight text-zinc-950">
                  {selectedProduct.name}
                </h1>
                <p className="mt-3 text-xs sm:text-sm text-zinc-600 leading-relaxed">
                  {selectedProduct.description}
                </p>
              </div>

              <div className="pt-1">
                <p className="text-2xl font-extrabold font-mono tabular-nums text-zinc-950">
                  {formatLKR(selectedProduct.price)}
                </p>
                <p className="text-[11px] text-zinc-500 mt-1">
                  Or 3 interest-free installments of {formatLKR(selectedProduct.price / 3)} · Free Islandwide Delivery
                </p>
              </div>

              {/* Sizes & Size Guide Trigger */}
              <div className="space-y-3 pt-2">
                <div className="flex items-center justify-between">
                  <span className="text-xs font-bold uppercase tracking-wider text-zinc-900">
                    Select Size
                  </span>
                  <button
                    type="button"
                    onClick={() => setSizeGuideOpen(true)}
                    className="text-xs font-bold text-zinc-900 underline hover:text-[#E11D48] cursor-pointer"
                  >
                    Size Guide
                  </button>
                </div>

                <div className="grid grid-cols-5 gap-2">
                  {ALL_SIZES.map((sz) => {
                    const onlineMap = selectedProduct.onlineSizeStocks ?? selectedProduct.sizeStocks;
                    const catalogSize =
                      onlineMap != null
                        ? Object.prototype.hasOwnProperty.call(onlineMap, sz)
                        : selectedProduct.availableSizes.includes(sz);
                    const qty = onlineMap?.[sz] ?? (catalogSize ? 1 : 0);
                    const isAvailable = catalogSize && qty > 0;
                    const isSelected = selectedSize === sz;
                    return (
                      <button
                        key={sz}
                        type="button"
                        disabled={!isAvailable}
                        onClick={() => setSelectedSize(sz)}
                        className={`py-2.5 text-xs font-mono rounded-xl transition-all ${
                          !isAvailable
                            ? 'text-zinc-300 bg-zinc-100 cursor-not-allowed line-through'
                            : isSelected
                            ? 'bg-zinc-950 text-white font-extrabold shadow-sm cursor-pointer'
                            : 'bg-zinc-50 border border-zinc-200/90 text-zinc-900 hover:border-zinc-950 font-semibold cursor-pointer'
                        }`}
                      >
                        {sz}
                      </button>
                    );
                  })}
                </div>
                {(() => {
                  const selectedQty =
                    selectedProduct.onlineSizeStocks?.[selectedSize] ??
                    selectedProduct.sizeStocks?.[selectedSize] ??
                    (selectedProduct.availableSizes.includes(selectedSize) ? 1 : 0);
                  if (selectedQty > 0) return null;
                  return (
                    <p className="text-xs font-semibold text-rose-600">
                      Out of stock (size {selectedSize})
                    </p>
                  );
                })()}
              </div>

              {/* Primary CTA Stack: Add to cart + Favourite */}
              <div className="space-y-3 pt-2">
                <button
                  type="button"
                  disabled={
                    (selectedProduct.onlineSizeStocks?.[selectedSize] ??
                      selectedProduct.sizeStocks?.[selectedSize] ??
                      (selectedProduct.availableSizes.includes(selectedSize) ? 1 : 0)) <= 0
                  }
                  onClick={() => handleAddToCart(selectedProduct, selectedSize)}
                  className="w-full py-3.5 px-6 rounded-xl bg-zinc-950 hover:bg-zinc-800 text-white font-bold text-sm transition-colors shadow-sm cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-zinc-950"
                >
                  {(selectedProduct.onlineSizeStocks?.[selectedSize] ??
                  selectedProduct.sizeStocks?.[selectedSize] ??
                  (selectedProduct.availableSizes.includes(selectedSize) ? 1 : 0)) > 0
                    ? 'Add to cart'
                    : 'Out of stock'}
                </button>

                <button
                  type="button"
                  onClick={() => toggleFavourite(selectedProduct.id)}
                  className="w-full py-3.5 px-6 rounded-xl border border-zinc-200/90 bg-zinc-50 hover:bg-zinc-100 hover:border-zinc-900 text-zinc-950 font-semibold text-sm transition-colors flex items-center justify-center gap-2 cursor-pointer"
                >
                  <Heart
                    className={`w-4 h-4 ${
                      favourites.includes(selectedProduct.id)
                        ? 'fill-[#E11D48] text-[#E11D48]'
                        : 'text-zinc-900'
                    }`}
                  />
                  <span>
                    {favourites.includes(selectedProduct.id) ? 'Saved in Favourites' : 'Favourite'}
                  </span>
                </button>
              </div>

              <ShareRow
                onWhatsApp={shareProductWhatsApp}
                onFacebook={shareProductFacebook}
                onCopy={copyProductLink}
                copied={shareCopied}
              />

              {/* Fabric Details Section */}
              <div className="pt-4 border-t border-zinc-100 space-y-1.5">
                <h3 className="text-xs font-bold uppercase tracking-wider text-zinc-950">
                  Fabric & Engineering
                </h3>
                <p className="text-xs text-zinc-600 leading-relaxed">
                  {selectedProduct.fabricDetails}
                </p>
              </div>
            </div>
          </div>

          {/* Section: "Complete The Look" */}
          <section className="mt-16 pt-12 border-t border-zinc-200/80">
            <h2 className="text-2xl font-extrabold tracking-tight text-zinc-950 mb-6">
              Complete The Look
            </h2>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-6 max-w-4xl">
              {completeTheLookProducts.map((item) => (
                <div
                  key={item.id}
                  onClick={() => openProductDetail(item)}
                  className="group flex flex-col bg-white rounded-2xl border border-zinc-200/90 hover:border-zinc-900 overflow-hidden shadow-[0_8px_24px_rgba(15,15,20,0.04)] hover:shadow-[0_20px_40px_rgba(15,15,20,0.1)] transition-all duration-300 cursor-pointer"
                >
                  <div className="aspect-[4/5] w-full bg-[#F3F0EA] overflow-hidden border-b border-zinc-100">
                    <ProductMedia product={item} view="front" />
                  </div>
                  <div className="p-4 space-y-1">
                    <div className="flex items-baseline justify-between">
                      <span className="text-xs font-extrabold font-mono tabular-nums text-zinc-950">
                        {formatLKR(item.price)}
                      </span>
                      <span className="text-[10px] font-mono uppercase tracking-widest text-zinc-500">
                        {item.tag} · {item.gsm}
                      </span>
                    </div>
                    <p className="text-sm font-bold text-zinc-900 group-hover:text-[#E11D48] transition-colors truncate">
                      {item.name}
                    </p>
                  </div>
                </div>
              ))}
            </div>
          </section>

          {/* Section: "You May Also Like" with < > Carousel Arrows */}
          <section className="mt-16 pt-12 border-t border-zinc-200/80">
            <div className="flex items-center justify-between mb-6">
              <h2 className="text-2xl font-extrabold tracking-tight text-zinc-950">
                You May Also Like
              </h2>
              <div className="flex items-center gap-2.5">
                <button
                  type="button"
                  onClick={() =>
                    setRecommendCarouselOffset((prev) =>
                      youMayAlsoLikeProducts.length === 0
                        ? 0
                        : prev === 0
                          ? youMayAlsoLikeProducts.length - 1
                          : prev - 1
                    )
                  }
                  className="w-10 h-10 rounded-xl bg-white border border-zinc-200/90 hover:border-zinc-950 flex items-center justify-center text-zinc-700 hover:text-zinc-950 shadow-2xs transition-colors cursor-pointer"
                  aria-label="Previous recommendations"
                >
                  <ChevronLeft className="w-5 h-5" />
                </button>
                <button
                  type="button"
                  onClick={() =>
                    setRecommendCarouselOffset((prev) =>
                      youMayAlsoLikeProducts.length === 0
                        ? 0
                        : (prev + 1) % youMayAlsoLikeProducts.length
                    )
                  }
                  className="w-10 h-10 rounded-xl bg-zinc-950 border border-zinc-950 flex items-center justify-center text-white hover:bg-zinc-800 shadow-2xs transition-colors cursor-pointer"
                  aria-label="Next recommendations"
                >
                  <ChevronRight className="w-5 h-5" />
                </button>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
              {visibleRecommended.map((item, idx) => (
                <div
                  key={`${item.id}-${idx}`}
                  onClick={() => openProductDetail(item)}
                  className="group flex flex-col bg-white rounded-2xl border border-zinc-200/90 hover:border-zinc-900 overflow-hidden shadow-[0_8px_24px_rgba(15,15,20,0.04)] hover:shadow-[0_20px_40px_rgba(15,15,20,0.1)] transition-all duration-300 cursor-pointer"
                >
                  <div className="aspect-[4/5] w-full bg-[#F3F0EA] overflow-hidden border-b border-zinc-100">
                    <ProductMedia product={item} view="front" />
                  </div>
                  <div className="p-4 space-y-1">
                    <div className="flex items-baseline justify-between">
                      <span className="text-xs font-extrabold font-mono tabular-nums text-zinc-950">
                        {formatLKR(item.price)}
                      </span>
                      <span className="text-[10px] font-mono uppercase tracking-widest text-zinc-500">
                        {item.tag} · {item.gsm}
                      </span>
                    </div>
                    <p className="text-sm font-bold text-zinc-900 group-hover:text-[#E11D48] transition-colors truncate">
                      {item.name}
                    </p>
                  </div>
                </div>
              ))}
            </div>
          </section>
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW 5: YOUR CART & WHATSAPP CHECKOUT (COD paused)                    */}
      {/* ===================================================================== */}
      {activeView === 'cart' && (
        <main className="flex-1 max-w-[1380px] w-full mx-auto px-4 sm:px-8 py-10">
          <h1 className="text-xl sm:text-2xl font-bold text-zinc-950 mb-8">Your Cart</h1>

          {/* Post-Order Completed Receipt Banner */}
          {completedReceipt && (
            <div className="mb-10 border border-emerald-300 bg-emerald-50/90 p-6 sm:p-8 rounded-2xl space-y-4">
              <div className="flex flex-wrap items-center justify-between gap-4 border-b border-emerald-200 pb-4">
                <div className="flex items-center gap-3">
                  <CheckCircle2 className="w-8 h-8 text-emerald-700 shrink-0" />
                  <div>
                    <p className="text-xs font-mono uppercase tracking-wider text-emerald-800">
                      ORDER PLACED · WHATSAPP
                    </p>
                    <h2 className="text-lg sm:text-xl font-extrabold text-zinc-950">
                      Order #{completedReceipt.orderId} Saved — Complete on WhatsApp
                    </h2>
                  </div>
                </div>
                <span className="font-mono text-sm font-bold text-emerald-950">
                  {completedReceipt.orderId}
                </span>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                <div>
                  <p className="text-zinc-500 font-semibold">Customer & Delivery</p>
                  <p className="font-bold text-zinc-900 mt-0.5">
                    {completedReceipt.customer.firstName} {completedReceipt.customer.lastName}
                  </p>
                  <p className="text-zinc-700">{completedReceipt.customer.address}</p>
                  <p className="text-zinc-700">
                    {completedReceipt.customer.city} · {completedReceipt.customer.phone}
                  </p>
                </div>
                <div>
                  <p className="text-zinc-500 font-semibold">Payment Details</p>
                  <p className="font-mono text-zinc-700 mt-0.5">
                    Method: {completedReceipt.paymentMethod}
                  </p>
                  <p className="text-zinc-600 mt-0.5">
                    {/* COD (paused) — restore later: Pay when your order arrives */}
                    Confirm details with us on WhatsApp
                  </p>
                </div>
                <div className="sm:text-right">
                  <p className="text-zinc-500 font-semibold">Order Total</p>
                  <p className="text-xl font-extrabold font-mono tabular-nums text-zinc-950 mt-0.5">
                    {formatLKR(completedReceipt.amount)}
                  </p>
                  <p className="text-zinc-600">{completedReceipt.paidAt}</p>
                </div>
              </div>

              <div className="pt-2 flex flex-wrap items-center gap-3">
                <button
                  onClick={() => {
                    setCompletedReceipt(null);
                    navigateTo('shop');
                  }}
                  className="px-6 py-2.5 bg-zinc-950 text-white text-xs font-bold rounded-xl cursor-pointer"
                >
                  Continue Shopping
                </button>
              </div>
            </div>
          )}

          {cart.length === 0 ? (
            <div className="rounded-2xl border border-zinc-200/90 bg-white p-12 text-center max-w-xl shadow-[0_8px_24px_rgba(15,15,20,0.04)]">
              <ShoppingBag className="w-10 h-10 mx-auto text-zinc-400 mb-3" />
              <p className="text-base font-bold text-zinc-950">Your shopping bag is empty</p>
              <p className="text-xs text-zinc-600 mt-1 mb-6">
                Explore our latest 280 GSM heavyweight box-fit tees, acid-wash drops, or kinetic activewear t-shirts.
              </p>
              <button
                onClick={() => navigateTo('shop')}
                className="px-7 py-3 bg-zinc-950 text-white text-xs font-bold rounded-xl cursor-pointer"
              >
                Explore Product Catalog
              </button>
            </div>
          ) : (
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
              {/* Left 7 Columns: Modern Horizontal Cart Item Cards */}
              <div className="lg:col-span-7 space-y-5">
                {cart.map((item) => (
                  <div
                    key={`${item.product.id}-${item.size}`}
                    className="relative rounded-2xl border border-zinc-200/90 bg-white p-5 sm:p-6 flex flex-col sm:flex-row gap-6 items-start shadow-[0_8px_24px_rgba(15,15,20,0.03)] hover:border-zinc-300 transition-colors"
                  >
                    {/* Delete Trash Button at Top-Right */}
                    <button
                      type="button"
                      onClick={() => handleRemoveFromCart(item.product.id, item.size)}
                      className="absolute top-4 right-4 p-2 rounded-lg text-zinc-500 hover:text-[#E11D48] hover:bg-zinc-100 transition-colors cursor-pointer"
                      aria-label={`Remove ${item.product.name} from cart`}
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>

                    {/* Framed Product Thumbnail on Left */}
                    <div
                      onClick={() => openProductDetail(item.product)}
                      className="w-32 sm:w-36 aspect-[4/5] rounded-xl border border-zinc-200/80 bg-[#F3F0EA] shrink-0 cursor-pointer overflow-hidden"
                    >
                      <ProductMedia product={item.product} view="front" showSpecTag={false} />
                    </div>

                    {/* Product Details & Quantity Selector */}
                    <div className="flex-1 pr-8 space-y-2.5">
                      <div className="text-[11px] font-mono uppercase tracking-wider text-zinc-500">
                        {item.product.tag} · {item.product.gsm}
                      </div>

                      <button
                        onClick={() => openProductDetail(item.product)}
                        className="text-left text-base font-bold text-zinc-950 hover:text-[#E11D48] transition-colors cursor-pointer"
                      >
                        {item.product.name}
                      </button>

                      <p className="text-xs text-zinc-600 leading-relaxed line-clamp-2 max-w-md">
                        {item.product.description}
                      </p>

                      <div className="pt-1 flex flex-wrap items-center gap-3 text-xs font-semibold text-zinc-900">
                        <span>Size: {item.size}</span>
                        <span className="text-zinc-300">·</span>
                        <span className="font-mono tabular-nums">
                          {formatLKR(item.product.price)} each
                        </span>
                      </div>

                      {/* Quantity stepper */}
                      <div className="pt-2 flex flex-col gap-1.5">
                        <div className="flex items-center gap-4">
                          {(() => {
                            const maxStock = maxOnlineStockFor(item.product, item.size);
                            const atMin = item.quantity <= 1;
                            const atMax = maxStock > 0 && item.quantity >= maxStock;
                            return (
                              <div className="inline-flex items-center rounded-xl border border-zinc-200/90 bg-zinc-50 overflow-hidden">
                                <button
                                  type="button"
                                  aria-label="Decrease quantity"
                                  disabled={atMin}
                                  onClick={() =>
                                    handleUpdateQuantity(
                                      item.product.id,
                                      item.size,
                                      item.quantity - 1
                                    )
                                  }
                                  className="p-2 text-zinc-950 hover:bg-zinc-100 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
                                >
                                  <Minus className="w-3.5 h-3.5" />
                                </button>
                                <span className="min-w-[2.25rem] text-center text-xs font-mono font-bold tabular-nums text-zinc-950">
                                  {item.quantity}
                                </span>
                                <button
                                  type="button"
                                  aria-label="Increase quantity"
                                  onClick={() => {
                                    if (atMax || maxStock <= 0) {
                                      window.alert(
                                        maxStock <= 0
                                          ? `Size ${item.size} is out of stock.`
                                          : `Only ${maxStock} in stock for size ${item.size}.`
                                      );
                                      return;
                                    }
                                    handleUpdateQuantity(
                                      item.product.id,
                                      item.size,
                                      item.quantity + 1
                                    );
                                  }}
                                  className={`p-2 text-zinc-950 hover:bg-zinc-100 cursor-pointer ${
                                    atMax || maxStock <= 0 ? 'opacity-40' : ''
                                  }`}
                                >
                                  <Plus className="w-3.5 h-3.5" />
                                </button>
                              </div>
                            );
                          })()}

                          <span className="text-xs font-mono font-extrabold tabular-nums text-zinc-950">
                            Subtotal: {formatLKR(item.product.price * item.quantity)}
                          </span>
                        </div>
                        {(() => {
                          const maxStock = maxOnlineStockFor(item.product, item.size);
                          if (maxStock <= 0) {
                            return (
                              <p className="text-[11px] font-semibold text-rose-600">
                                Out of stock (size {item.size})
                              </p>
                            );
                          }
                          if (item.quantity >= maxStock) {
                            return (
                              <p className="text-[11px] font-semibold text-amber-700">
                                Maximum available: {maxStock} (size {item.size})
                              </p>
                            );
                          }
                          return null;
                        })()}
                      </div>
                    </div>
                  </div>
                ))}
              </div>

              {/* Right 5 Columns: Order Cost Summary + WhatsApp Checkout */}
              <div className="lg:col-span-5 space-y-6">
                {/* "Your Cart" Cost Breakdown Card */}
                <div className="bg-white rounded-2xl border border-zinc-200/90 p-6 space-y-4 shadow-[0_8px_24px_rgba(15,15,20,0.03)]">
                  <h2 className="text-sm font-extrabold uppercase tracking-wider text-zinc-950">
                    Order Summary
                  </h2>

                  <div className="space-y-2.5 text-xs sm:text-sm">
                    <p className="font-semibold text-zinc-700">
                      {totalCartItems} {totalCartItems === 1 ? 'Item' : 'Items'} in bag
                    </p>
                    <div className="flex items-center justify-between text-zinc-700">
                      <span>Total Product Cost</span>
                      <span className="font-mono tabular-nums font-semibold text-zinc-950">
                        {formatLKR(totalProductCost)}
                      </span>
                    </div>
                    <div className="flex items-center justify-between text-zinc-700">
                      <span>Total Delivery Cost</span>
                      <span className="font-semibold text-emerald-700">Free Express</span>
                    </div>
                  </div>

                  <hr className="border-zinc-200" />

                  <div className="flex items-baseline justify-between">
                    <span className="text-sm font-extrabold text-zinc-950">Total</span>
                    <span className="text-xl font-extrabold font-mono tabular-nums text-zinc-950">
                      {formatLKR(totalProductCost)}
                    </span>
                  </div>
                </div>

                {/* Shipping & WhatsApp Checkout Form — COD (paused) restore later */}
                <form
                  onSubmit={handlePlaceWhatsAppOrder}
                  className="bg-white rounded-2xl border border-zinc-200/90 p-6 space-y-4 shadow-[0_8px_24px_rgba(15,15,20,0.04)]"
                >
                  <div className="flex items-center justify-between border-b border-zinc-100 pb-3">
                    <div>
                      <h3 className="text-sm font-extrabold uppercase tracking-wider text-zinc-950">
                        Delivery Details · WhatsApp Order
                      </h3>
                    </div>
                    <button
                      type="button"
                      onClick={handleResetCustomer}
                      className="text-[11px] text-zinc-500 hover:text-zinc-950 underline flex items-center gap-1 cursor-pointer"
                      title="Clear delivery address"
                    >
                      <RotateCcw className="w-3 h-3" />
                      <span>Reset</span>
                    </button>
                  </div>

                  {member ? (
                    <p className="text-[11px] text-zinc-600 rounded-xl bg-zinc-50 border border-zinc-100 px-3 py-2.5">
                      Ordering as <span className="font-semibold text-zinc-950">{member.name}</span>.
                      This order is saved to your account.
                    </p>
                  ) : (
                    <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] text-zinc-600 rounded-xl bg-zinc-50 border border-zinc-100 px-3 py-2.5">
                      <span>Guest checkout — no account needed.</span>
                      <span className="flex items-center gap-2 shrink-0">
                        <button
                          type="button"
                          onClick={() => openAuthModal('login')}
                          className="font-semibold text-zinc-950 underline hover:no-underline cursor-pointer"
                        >
                          Log in
                        </button>
                        <span className="text-zinc-300" aria-hidden="true">
                          ·
                        </span>
                        <button
                          type="button"
                          onClick={() => openAuthModal('register')}
                          className="font-semibold text-zinc-950 underline hover:no-underline cursor-pointer"
                        >
                          Sign up
                        </button>
                      </span>
                    </div>
                  )}

                  <div className="grid grid-cols-2 gap-3">
                    <div>
                      <label className="block text-xs font-semibold text-zinc-700 mb-1">
                        First Name
                      </label>
                      <input
                        type="text"
                        required
                        value={customerDetails.firstName}
                        onChange={(e) =>
                          setCustomerDetails({ ...customerDetails, firstName: e.target.value })
                        }
                        className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-semibold text-zinc-700 mb-1">
                        Last Name
                      </label>
                      <input
                        type="text"
                        required
                        value={customerDetails.lastName}
                        onChange={(e) =>
                          setCustomerDetails({ ...customerDetails, lastName: e.target.value })
                        }
                        className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                      />
                    </div>
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                      <label className="block text-xs font-semibold text-zinc-700 mb-1">
                        Email Address
                      </label>
                      <input
                        type="email"
                        required
                        value={customerDetails.email}
                        onChange={(e) =>
                          setCustomerDetails({ ...customerDetails, email: e.target.value })
                        }
                        className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-semibold text-zinc-700 mb-1">
                        Mobile Phone (LK)
                      </label>
                      <input
                        type="tel"
                        inputMode="numeric"
                        required
                        pattern="\d{10}"
                        maxLength={10}
                        title={PHONE_ERROR}
                        placeholder="0771234567"
                        value={customerDetails.phone}
                        onChange={(e) =>
                          setCustomerDetails({
                            ...customerDetails,
                            phone: sanitizePhoneInput(e.target.value),
                          })
                        }
                        className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                      />
                      <p className="mt-1 text-[11px] text-zinc-500">Exactly 10 digits</p>
                    </div>
                  </div>

                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">
                      Street Delivery Address
                    </label>
                    <input
                      type="text"
                      required
                      value={customerDetails.address}
                      onChange={(e) =>
                        setCustomerDetails({ ...customerDetails, address: e.target.value })
                      }
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>

                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">
                      City
                    </label>
                    <input
                      type="text"
                      required
                      value={customerDetails.city}
                      onChange={(e) =>
                        setCustomerDetails({ ...customerDetails, city: e.target.value })
                      }
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>

                  {orderError && (
                    <p className="text-xs text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-2">
                      {orderError}
                    </p>
                  )}

                  <button
                    type="submit"
                    disabled={orderSubmitting || cart.length === 0}
                    className="w-full py-3.5 px-6 bg-zinc-950 hover:bg-zinc-800 disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-sm rounded-xl transition-colors flex items-center justify-center gap-2.5 shadow-sm cursor-pointer"
                  >
                    <MessageSquare className="w-4 h-4" />
                    <span>
                      {orderSubmitting
                        ? 'Placing Order…'
                        : `Place WhatsApp Order · ${formatLKR(totalProductCost)}`}
                    </span>
                  </button>

                  <p className="text-[11px] text-zinc-500 text-center">
                    {/* COD (paused) — restore later: Cash on Delivery · Islandwide Express Courier */}
                    Order is saved with an Order # · details open in WhatsApp
                  </p>
                </form>
              </div>
            </div>
          )}
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW: MEMBER ACCOUNT                                                  */}
      {/* ===================================================================== */}
      {activeView === 'memberAccount' && member && (
        <main className="flex-1 max-w-[720px] w-full mx-auto px-4 sm:px-8 py-10 space-y-8">
          <div className="flex items-center justify-between gap-4">
            <div>
              <h1 className="text-2xl font-extrabold text-zinc-950">My Account</h1>
              <p className="text-sm text-zinc-500 mt-1">Update your details and password</p>
            </div>
            <button
              type="button"
              onClick={() => void loadMemberOrders()}
              className="px-4 py-2 rounded-xl border border-zinc-200 text-xs font-bold hover:border-zinc-900 cursor-pointer"
            >
              My Orders
            </button>
          </div>

          <form
            onSubmit={(e) => void handleProfileSave(e)}
            className="bg-white rounded-2xl border border-zinc-200 p-6 space-y-4"
          >
            <h2 className="text-sm font-extrabold uppercase tracking-wider text-zinc-950">
              Profile
            </h2>
            <div>
              <label className="block text-xs font-semibold text-zinc-700 mb-1">Name</label>
              <input
                type="text"
                required
                value={profileForm.name}
                onChange={(e) => setProfileForm({ ...profileForm, name: e.target.value })}
                className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-zinc-700 mb-1">Email</label>
              <input
                type="email"
                required
                value={profileForm.email}
                onChange={(e) => setProfileForm({ ...profileForm, email: e.target.value })}
                className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
              />
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label className="block text-xs font-semibold text-zinc-700 mb-1">Phone</label>
                <input
                  type="tel"
                  required
                  inputMode="numeric"
                  value={profileForm.phone}
                  onChange={(e) =>
                    setProfileForm({ ...profileForm, phone: sanitizePhoneInput(e.target.value) })
                  }
                  className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-zinc-700 mb-1">WhatsApp</label>
                <input
                  type="tel"
                  required
                  inputMode="numeric"
                  value={profileForm.whatsapp}
                  onChange={(e) =>
                    setProfileForm({
                      ...profileForm,
                      whatsapp: sanitizePhoneInput(e.target.value),
                    })
                  }
                  className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                />
              </div>
            </div>
            <div>
              <label className="block text-xs font-semibold text-zinc-700 mb-1">Address</label>
              <input
                type="text"
                value={profileForm.address}
                onChange={(e) => setProfileForm({ ...profileForm, address: e.target.value })}
                className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-zinc-700 mb-1">City</label>
              <input
                type="text"
                value={profileForm.city}
                onChange={(e) => setProfileForm({ ...profileForm, city: e.target.value })}
                className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
              />
            </div>
            {profileError ? (
              <p className="text-xs text-rose-600 font-medium">{profileError}</p>
            ) : null}
            {profileMessage ? (
              <p className="text-xs text-emerald-700 font-medium">{profileMessage}</p>
            ) : null}
            <button
              type="submit"
              disabled={profileSaving}
              className="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-xs font-bold hover:bg-zinc-800 cursor-pointer disabled:opacity-60"
            >
              {profileSaving ? 'Saving…' : 'Save profile'}
            </button>
          </form>

          <form
            onSubmit={(e) => void handlePasswordSave(e)}
            className="bg-white rounded-2xl border border-zinc-200 p-6 space-y-4"
          >
            <h2 className="text-sm font-extrabold uppercase tracking-wider text-zinc-950">
              Change password
            </h2>
            <div>
              <label className="block text-xs font-semibold text-zinc-700 mb-1">
                Current password
              </label>
              <input
                type="password"
                required
                value={passwordForm.current_password}
                onChange={(e) =>
                  setPasswordForm({ ...passwordForm, current_password: e.target.value })
                }
                className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-zinc-700 mb-1">New password</label>
              <input
                type="password"
                required
                minLength={8}
                value={passwordForm.password}
                onChange={(e) => setPasswordForm({ ...passwordForm, password: e.target.value })}
                className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-zinc-700 mb-1">
                Confirm new password
              </label>
              <input
                type="password"
                required
                minLength={8}
                value={passwordForm.password_confirmation}
                onChange={(e) =>
                  setPasswordForm({ ...passwordForm, password_confirmation: e.target.value })
                }
                className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
              />
            </div>
            {passwordError ? (
              <p className="text-xs text-rose-600 font-medium">{passwordError}</p>
            ) : null}
            {passwordMessage ? (
              <p className="text-xs text-emerald-700 font-medium">{passwordMessage}</p>
            ) : null}
            <button
              type="submit"
              disabled={passwordSaving}
              className="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-xs font-bold hover:bg-zinc-800 cursor-pointer disabled:opacity-60"
            >
              {passwordSaving ? 'Updating…' : 'Update password'}
            </button>
          </form>
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW: MEMBER ORDERS                                                   */}
      {/* ===================================================================== */}
      {activeView === 'memberOrders' && (
        <main className="flex-1 max-w-[900px] w-full mx-auto px-4 sm:px-8 py-10">
          <div className="flex items-center justify-between gap-4 mb-8">
            <div>
              <h1 className="text-2xl font-extrabold text-zinc-950">My Orders</h1>
              <p className="text-sm text-zinc-500 mt-1">
                {member ? `Orders for ${member.email}` : 'Sign in to view your orders'}
              </p>
            </div>
            <button
              type="button"
              onClick={() => navigateTo('shop')}
              className="px-4 py-2 rounded-xl border border-zinc-200 text-xs font-bold hover:border-zinc-900 cursor-pointer"
            >
              Continue shopping
            </button>
          </div>

          {memberOrdersLoading ? (
            <p className="text-sm text-zinc-500">Loading orders…</p>
          ) : memberOrders.length === 0 ? (
            <div className="rounded-2xl border border-zinc-200 bg-white p-8 text-center space-y-3">
              <p className="text-sm text-zinc-600">No orders linked to this account yet.</p>
              <button
                type="button"
                onClick={() => navigateTo('shop')}
                className="px-4 py-2.5 rounded-xl bg-zinc-950 text-white text-xs font-bold cursor-pointer"
              >
                Shop now
              </button>
            </div>
          ) : (
            <ul className="space-y-4">
              {memberOrders.map((order) => (
                <li
                  key={order.id}
                  className="rounded-2xl border border-zinc-200 bg-white p-5 space-y-3"
                >
                  <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                      <p className="font-mono text-sm font-bold text-zinc-950">{order.order_number}</p>
                      <p className="text-xs text-zinc-500 mt-0.5 capitalize">{order.status}</p>
                    </div>
                    <p className="font-mono text-sm font-bold">{order.formatted_total || formatLKR(order.total)}</p>
                  </div>
                  {order.items && order.items.length > 0 ? (
                    <ul className="space-y-1.5 border-t border-zinc-100 pt-3">
                      {order.items.map((item, idx) => (
                        <li key={`${order.id}-${idx}`} className="flex justify-between gap-3 text-xs text-zinc-600">
                          <span>
                            {item.product_name} · {item.size} × {item.quantity}
                          </span>
                          <span className="font-mono shrink-0">{formatLKR(item.line_total)}</span>
                        </li>
                      ))}
                    </ul>
                  ) : null}
                </li>
              ))}
            </ul>
          )}
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW 6: TEAMWEAR & CUSTOM EVENT T-SHIRTS HUB                          */}
      {/* ===================================================================== */}
      {activeView === 'teamwear' && (
        <main className="flex-1">
          <HeroBannerSlider
            banners={teamwearBanners}
            loading={catalogLoading}
            onShopFallback={() => navigateTo('teamwear')}
          />
          <div className="max-w-[1380px] w-full mx-auto px-4 sm:px-8 py-10 space-y-10">
            <TeamwearSection
              items={teamwearHubItems}
              schools={schools}
              loading={catalogLoading}
              contentBlocks={contentBlocks}
              onOpenItem={openTeamwearDetail}
            />
          </div>
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW 6a: TEAMWEAR CATALOG                                             */}
      {/* ===================================================================== */}
      {activeView === 'teamwearCatalog' && (
        <main className="flex-1 max-w-[1380px] w-full mx-auto px-4 sm:px-8 py-10">
          <TeamwearCatalogSection
            items={teamwearCatalogItems}
            categories={teamwearCategories}
            loading={catalogLoading}
            onOpenItem={openTeamwearDetail}
          />
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW 6b: TEAMWEAR DETAIL (PDP-STYLE)                                  */}
      {/* ===================================================================== */}
      {activeView === 'teamwearPdp' && selectedTeamwear && (
        <main className="flex-1 max-w-[1380px] w-full mx-auto px-4 sm:px-8 py-8">
          <nav
            aria-label="Breadcrumb"
            className="flex flex-wrap items-center gap-3 text-xs sm:text-sm pb-6"
          >
            <button
              type="button"
              onClick={() => navigateTo('teamwear')}
              className="font-bold underline text-zinc-950 hover:text-[#E11D48] cursor-pointer"
            >
              Back
            </button>
            <span className="text-zinc-400">·</span>
            <button
              type="button"
              onClick={() => navigateTo('teamwear')}
              className="font-semibold underline text-zinc-950 cursor-pointer"
            >
              Teamwear
            </button>
            {selectedTeamwear.school?.name && (
              <>
                <span className="text-zinc-400">·</span>
                <span className="font-semibold text-zinc-950">
                  {selectedTeamwear.school.name}
                </span>
              </>
            )}
            <span className="text-zinc-400">·</span>
            <span className="text-zinc-600 truncate max-w-[260px]">
              {selectedTeamwear.name}
            </span>
          </nav>

          <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div className="lg:col-span-7">
              {(() => {
                const gallery = teamwearGalleryUrls;
                const hasGallery = gallery.length > 0;
                const subGallery = hasGallery ? gallery.slice(1) : [];
                const maxGalleryIndex = Math.max(gallery.length - 1, 0);
                const safeSecondary = Math.min(
                  Math.max(teamwearSecondaryIndex, subGallery.length > 0 ? 1 : 0),
                  maxGalleryIndex
                );
                const mainUrl = gallery[0] || null;
                const secondaryUrl = gallery[safeSecondary] || mainUrl;

                return (
                  <>
                    <div className="grid grid-cols-1 sm:grid-cols-2 rounded-2xl border border-zinc-200/90 bg-white overflow-hidden shadow-[0_12px_32px_rgba(15,15,20,0.05)]">
                      <div className="relative aspect-[3/4] border-b sm:border-b-0 sm:border-r border-zinc-200/80 group bg-[#F3F0EA]">
                        <button
                          type="button"
                          className="absolute inset-0 z-[1] cursor-zoom-in"
                          onClick={() => {
                            if (!mainUrl) return;
                            setTeamwearZoomScaled(false);
                            setTeamwearZoomIndex(0);
                          }}
                          aria-label="Zoom main image"
                        />
                        {mainUrl ? (
                          // eslint-disable-next-line @next/next/no-img-element
                          <img
                            src={mainUrl}
                            alt={selectedTeamwear.name}
                            className="h-full w-full object-cover"
                          />
                        ) : (
                          <div className="h-full w-full bg-gradient-to-br from-zinc-200 to-zinc-100" />
                        )}
                        <span className="pointer-events-none absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-xl bg-white/95 border border-zinc-200 px-3 py-2 text-[11px] font-bold shadow-sm">
                          <ZoomIn className="w-3.5 h-3.5" />
                          Zoom
                        </span>
                      </div>
                      <div className="relative aspect-[3/4] group bg-[#F3F0EA]">
                        <button
                          type="button"
                          className="absolute inset-0 z-[1] cursor-zoom-in"
                          onClick={() => {
                            if (!secondaryUrl) return;
                            setTeamwearZoomScaled(false);
                            setTeamwearZoomIndex(safeSecondary);
                          }}
                          aria-label="Zoom selected image"
                        />
                        {secondaryUrl ? (
                          // eslint-disable-next-line @next/next/no-img-element
                          <img
                            src={secondaryUrl}
                            alt=""
                            className="h-full w-full object-cover"
                          />
                        ) : (
                          <div className="h-full w-full bg-gradient-to-br from-zinc-200 to-zinc-100" />
                        )}
                        <span className="pointer-events-none absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-xl bg-white/95 border border-zinc-200 px-3 py-2 text-[11px] font-bold shadow-sm">
                          <ZoomIn className="w-3.5 h-3.5" />
                          Zoom
                        </span>
                      </div>
                    </div>

                    {subGallery.length > 0 && (
                      <div
                        className={`grid gap-3 sm:gap-4 mt-4 ${
                          subGallery.length <= 3
                            ? 'grid-cols-3 sm:w-3/5'
                            : subGallery.length === 4
                              ? 'grid-cols-4'
                              : 'grid-cols-4 sm:grid-cols-5'
                        }`}
                      >
                        {subGallery.map((url, subIdx) => {
                          const idx = subIdx + 1;
                          return (
                            <button
                              key={`${url}-${idx}`}
                              type="button"
                              onClick={() => setTeamwearSecondaryIndex(idx)}
                              className={`aspect-square bg-[#F3F0EA] rounded-xl overflow-hidden border transition-all cursor-pointer ${
                                safeSecondary === idx
                                  ? 'border-zinc-950 ring-2 ring-zinc-950/15 shadow-sm'
                                  : 'border-zinc-200/90 opacity-75 hover:opacity-100 hover:border-zinc-400'
                              }`}
                            >
                              {/* eslint-disable-next-line @next/next/no-img-element */}
                              <img src={url} alt="" className="h-full w-full object-cover" />
                            </button>
                          );
                        })}
                      </div>
                    )}
                  </>
                );
              })()}
            </div>

            <div className="lg:col-span-5 bg-white rounded-2xl border border-zinc-200/90 p-6 sm:p-8 shadow-[0_12px_32px_rgba(15,15,20,0.04)] space-y-6">
              <div>
                <p className="text-xs font-mono uppercase tracking-widest text-zinc-500 mb-1.5">
                  Teamwear
                  {selectedTeamwear.fit ? ` · ${selectedTeamwear.fit}` : ''}
                  {selectedTeamwear.gsm ? ` · ${selectedTeamwear.gsm}` : ''}
                </p>
                <h1 className="text-2xl sm:text-3xl font-extrabold tracking-tight text-zinc-950">
                  {selectedTeamwear.name}
                </h1>
                {selectedTeamwear.summary && (
                  <p className="mt-3 text-xs sm:text-sm text-zinc-600 leading-relaxed">
                    {selectedTeamwear.summary}
                  </p>
                )}
                {selectedTeamwear.description && (
                  <p className="mt-3 text-xs sm:text-sm text-zinc-600 leading-relaxed">
                    {selectedTeamwear.description}
                  </p>
                )}
              </div>

              <div className="pt-1">
                {selectedTeamwear.show_price !== false && (
                  <p className="text-2xl font-extrabold font-mono tabular-nums text-zinc-950">
                    {selectedTeamwear.base_price != null
                      ? `From ${formatLKR(selectedTeamwear.base_price)}`
                      : 'Quote on request'}
                  </p>
                )}
                <p className="text-[11px] text-zinc-500 mt-1">
                  Min qty {selectedTeamwear.min_quantity}
                  {selectedTeamwear.lead_time_days
                    ? ` · ${selectedTeamwear.lead_time_days} days lead time`
                    : ''}
                </p>
              </div>

              {selectedTeamwear.available_sizes.length > 0 && (
                <div className="space-y-2">
                  <p className="text-xs font-bold uppercase tracking-wider text-zinc-900">
                    Sizes
                  </p>
                  <div className="flex flex-wrap gap-2">
                    {selectedTeamwear.available_sizes.map((sz) => (
                      <span
                        key={sz}
                        className="min-w-11 h-10 px-3 inline-flex items-center justify-center rounded-xl border border-zinc-200 text-xs font-bold"
                      >
                        {sz}
                      </span>
                    ))}
                  </div>
                </div>
              )}

              {hasSizeChart(selectedTeamwear.size_chart) && (
                <div className="space-y-2 pt-1 border-t border-zinc-100">
                  <p className="text-xs font-bold uppercase tracking-wider text-zinc-900">
                    Size guide
                  </p>
                  <SizeChartTable chart={selectedTeamwear.size_chart} />
                </div>
              )}

              {selectedTeamwear.color_options.length > 0 && (
                <div className="space-y-2">
                  <p className="text-xs font-bold uppercase tracking-wider text-zinc-900">
                    Colors
                  </p>
                  <div className="flex flex-wrap gap-2">
                    {selectedTeamwear.color_options.map((color) => (
                      <span
                        key={color}
                        className="px-3 h-10 inline-flex items-center rounded-xl border border-zinc-200 text-xs font-semibold"
                      >
                        {color}
                      </span>
                    ))}
                  </div>
                </div>
              )}

              {selectedTeamwear.fabric_details && (
                <div className="pt-1 border-t border-zinc-100">
                  <p className="text-xs font-bold uppercase tracking-wider text-zinc-900 mb-2">
                    Fabric
                  </p>
                  <p className="text-sm text-zinc-600 leading-relaxed">
                    {selectedTeamwear.fabric_details}
                  </p>
                </div>
              )}

              <ShareRow
                onWhatsApp={shareTeamwearWhatsApp}
                onFacebook={shareTeamwearFacebook}
                onCopy={copyTeamwearLink}
                copied={shareCopied}
              />

              {selectedTeamwear.show_preorder !== false && (
                <button
                  type="button"
                  onClick={() => setTeamwearPreorderOpen(true)}
                  className="w-full py-4 rounded-xl bg-zinc-950 text-white text-xs font-bold uppercase tracking-wider hover:bg-zinc-800 transition-colors cursor-pointer"
                >
                  Preorder
                </button>
              )}
            </div>
          </div>
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW 7: ABOUT US PAGE                                                 */}
      {/* ===================================================================== */}
      {activeView === 'about' && (
        <main className="flex-1 max-w-[1240px] w-full mx-auto px-4 sm:px-8 py-12 space-y-10">
          {/* Hero Narrative Card */}
          <div className="rounded-3xl bg-zinc-950 text-white p-8 sm:p-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center shadow-xl">
            <div className="lg:col-span-7 space-y-4">
              <p
                className="text-xs font-mono uppercase tracking-[0.22em] text-amber-400"
                style={blockStyle(contentBlocks, 'about.hero_eyebrow')}
              >
                {blockBody(contentBlocks, 'about.hero_eyebrow', 'ABOUT US · HEYRAKI APPAREL ARCHIVE')}
              </p>
              <h1
                className="text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.08]"
                style={blockStyle(contentBlocks, 'about.hero_title')}
              >
                {blockBody(
                  contentBlocks,
                  'about.hero_title',
                  'Heavyweight Box-Fit T-Shirts & Kinetic Streetwear Built To Endure.'
                )}
              </h1>
              <p
                className="text-sm sm:text-base text-zinc-300 leading-relaxed max-w-2xl"
                style={blockStyle(contentBlocks, 'about.hero_body')}
              >
                {blockBody(
                  contentBlocks,
                  'about.hero_body',
                  'Heyraki was founded with a singular mission: to engineer heavyweight t-shirts that never lose their structure, collar tension, or colour depth. Every garment is cut from custom-milled 265–280 GSM combed single-jersey cotton and breathable 175 GSM AeroMesh.'
                )}
              </p>
              <div className="pt-3 flex flex-wrap items-center gap-3">
                <button
                  type="button"
                  onClick={() => openShopWithFilter({ subcategory: 'T-Shirts' })}
                  className="px-6 py-3 rounded-xl bg-white text-zinc-950 text-xs font-bold hover:bg-zinc-100 transition-colors inline-flex items-center gap-2 cursor-pointer"
                >
                  <span>Explore T-Shirt Collection</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
                <button
                  type="button"
                  onClick={() => navigateTo('contact')}
                  className="px-6 py-3 rounded-xl border border-white/25 text-white text-xs font-bold hover:bg-white/10 transition-colors cursor-pointer"
                >
                  Contact Our Team
                </button>
              </div>
            </div>

            <div className="lg:col-span-5 aspect-[4/4] max-h-[340px] w-full rounded-2xl overflow-hidden bg-[#F5F3EE]">
              <GarmentVisual
                silhouette="oversized-tee"
                primaryColor="#18181B"
                secondaryColor="#27272A"
                accentColor="#E11D48"
                graphicCode="HRK // 01"
                view="front"
                gsm="280 GSM"
              />
            </div>
          </div>

          {/* 3 Core Engineering Pillars */}
          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div className="p-6 sm:p-7 rounded-2xl bg-white border border-zinc-200/90 shadow-[0_8px_24px_rgba(15,15,20,0.04)] space-y-2.5">
              <p
                className="text-xs font-mono text-[#E11D48] font-bold uppercase tracking-wider"
                style={blockStyle(contentBlocks, 'about.pillar1_eyebrow')}
              >
                {blockBody(contentBlocks, 'about.pillar1_eyebrow', '01. Heavyweight Fabric')}
              </p>
              <h2
                className="text-lg font-extrabold text-zinc-950"
                style={blockStyle(contentBlocks, 'about.pillar1_title')}
              >
                {blockBody(contentBlocks, 'about.pillar1_title', '280 GSM Combed Ring-Spun Cotton')}
              </h2>
              <p
                className="text-xs sm:text-sm text-zinc-600 leading-relaxed"
                style={blockStyle(contentBlocks, 'about.pillar1_body')}
              >
                {blockBody(
                  contentBlocks,
                  'about.pillar1_body',
                  'Pre-shrunk enzyme-washed single jersey engineered to hold a structured drop-shoulder box silhouette and thick 1.2-inch ribbed crew collar wash after wash.'
                )}
              </p>
            </div>

            <div className="p-6 sm:p-7 rounded-2xl bg-white border border-zinc-200/90 shadow-[0_8px_24px_rgba(15,15,20,0.04)] space-y-2.5">
              <p
                className="text-xs font-mono text-[#E11D48] font-bold uppercase tracking-wider"
                style={blockStyle(contentBlocks, 'about.pillar2_eyebrow')}
              >
                {blockBody(contentBlocks, 'about.pillar2_eyebrow', '02. Craft & Finishes')}
              </p>
              <h2
                className="text-lg font-extrabold text-zinc-950"
                style={blockStyle(contentBlocks, 'about.pillar2_title')}
              >
                {blockBody(contentBlocks, 'about.pillar2_title', 'High-Density Puff-Ink & Acid Wash')}
              </h2>
              <p
                className="text-xs sm:text-sm text-zinc-600 leading-relaxed"
                style={blockStyle(contentBlocks, 'about.pillar2_body')}
              >
                {blockBody(
                  contentBlocks,
                  'about.pillar2_body',
                  'From raised 3D puff-ink typography and custom pigment mineral washes to laser-perforated AeroGrid active tees, every piece is finished in small-batch runs.'
                )}
              </p>
            </div>

            <div className="p-6 sm:p-7 rounded-2xl bg-white border border-zinc-200/90 shadow-[0_8px_24px_rgba(15,15,20,0.04)] space-y-2.5">
              <p
                className="text-xs font-mono text-[#E11D48] font-bold uppercase tracking-wider"
                style={blockStyle(contentBlocks, 'about.pillar3_eyebrow')}
              >
                {blockBody(contentBlocks, 'about.pillar3_eyebrow', '03. Islandwide Service')}
              </p>
              <h2
                className="text-lg font-extrabold text-zinc-950"
                style={blockStyle(contentBlocks, 'about.pillar3_title')}
              >
                {blockBody(
                  contentBlocks,
                  'about.pillar3_title',
                  'Free Express Courier & Easy Exchanges'
                )}
              </h2>
              <p
                className="text-xs sm:text-sm text-zinc-600 leading-relaxed"
                style={blockStyle(contentBlocks, 'about.pillar3_body')}
              >
                {blockBody(
                  contentBlocks,
                  'about.pillar3_body',
                  'Every order includes complimentary islandwide express delivery across Sri Lanka along with a 14-day hassle-free size exchange guarantee.'
                )}
              </p>
            </div>
          </div>
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW 7B: CONTACT US PAGE                                              */}
      {/* ===================================================================== */}
      {activeView === 'contact' && (
        <main className="flex-1 max-w-[1240px] w-full mx-auto px-4 sm:px-8 py-12 space-y-10">
          <div className="space-y-2">
            <p
              className="text-xs font-mono uppercase tracking-[0.22em] text-zinc-500"
              style={blockStyle(contentBlocks, 'contact.eyebrow')}
            >
              {blockBody(contentBlocks, 'contact.eyebrow', 'CUSTOMER CARE & CUSTOM ORDERS')}
            </p>
            <h1
              className="text-3xl sm:text-4xl font-extrabold tracking-tight text-zinc-950"
              style={blockStyle(contentBlocks, 'contact.title')}
            >
              {blockBody(contentBlocks, 'contact.title', 'Contact Us')}
            </h1>
            <p
              className="text-xs sm:text-sm text-zinc-600 max-w-xl"
              style={blockStyle(contentBlocks, 'contact.body')}
            >
              {blockBody(
                contentBlocks,
                'contact.body',
                'Have a question about T-shirt sizing, order tracking, or custom bulk event T-shirt packs? Reach out to our team below.'
              )}
            </p>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {/* Left 5 Columns: Direct Contact Channels */}
            <div className="lg:col-span-5 space-y-4">
              <div className="p-6 rounded-2xl bg-white border border-zinc-200/90 shadow-[0_8px_24px_rgba(15,15,20,0.04)] flex items-start gap-4">
                <div className="w-10 h-10 rounded-xl bg-zinc-950 text-white flex items-center justify-center shrink-0">
                  <Mail className="w-4 h-4" />
                </div>
                <div className="space-y-1">
                  <p
                    className="text-xs font-mono uppercase tracking-wider text-zinc-500"
                    style={blockStyle(contentBlocks, 'contact.email_label')}
                  >
                    {blockBody(contentBlocks, 'contact.email_label', 'Email Support')}
                  </p>
                  <p
                    className="text-sm font-extrabold text-zinc-950"
                    style={blockStyle(contentBlocks, 'contact.email_value')}
                  >
                    {blockBody(contentBlocks, 'contact.email_value', 'support@heyraki.com')}
                  </p>
                  <p
                    className="text-xs text-zinc-600"
                    style={blockStyle(contentBlocks, 'contact.email_body')}
                  >
                    {blockBody(
                      contentBlocks,
                      'contact.email_body',
                      'For order inquiries, size exchanges, and custom crew T-shirt quotes.'
                    )}
                  </p>
                </div>
              </div>

              <div className="p-6 rounded-2xl bg-white border border-zinc-200/90 shadow-[0_8px_24px_rgba(15,15,20,0.04)] flex items-start gap-4">
                <div className="w-10 h-10 rounded-xl bg-zinc-950 text-white flex items-center justify-center shrink-0">
                  <Phone className="w-4 h-4" />
                </div>
                <div className="space-y-1">
                  <p
                    className="text-xs font-mono uppercase tracking-wider text-zinc-500"
                    style={blockStyle(contentBlocks, 'contact.phone_label')}
                  >
                    {blockBody(contentBlocks, 'contact.phone_label', 'Hotline & WhatsApp')}
                  </p>
                  <p
                    className="text-sm font-extrabold text-zinc-950"
                    style={blockStyle(contentBlocks, 'contact.phone_value')}
                  >
                    {blockBody(contentBlocks, 'contact.phone_value', '+94 77 123 4567')}
                  </p>
                  <p
                    className="text-xs text-zinc-600"
                    style={blockStyle(contentBlocks, 'contact.phone_body')}
                  >
                    {blockBody(
                      contentBlocks,
                      'contact.phone_body',
                      'Instant assistance for sizing recommendations and delivery tracking.'
                    )}
                  </p>
                </div>
              </div>

              <div className="p-6 rounded-2xl bg-white border border-zinc-200/90 shadow-[0_8px_24px_rgba(15,15,20,0.04)] flex items-start gap-4">
                <div className="w-10 h-10 rounded-xl bg-zinc-950 text-white flex items-center justify-center shrink-0">
                  <Clock className="w-4 h-4" />
                </div>
                <div className="space-y-1">
                  <p
                    className="text-xs font-mono uppercase tracking-wider text-zinc-500"
                    style={blockStyle(contentBlocks, 'contact.hours_label')}
                  >
                    {blockBody(contentBlocks, 'contact.hours_label', 'Support Hours')}
                  </p>
                  <p
                    className="text-sm font-extrabold text-zinc-950"
                    style={blockStyle(contentBlocks, 'contact.hours_value')}
                  >
                    {blockBody(
                      contentBlocks,
                      'contact.hours_value',
                      'Monday – Saturday · 9:00 AM – 7:00 PM'
                    )}
                  </p>
                  <p
                    className="text-xs text-zinc-600"
                    style={blockStyle(contentBlocks, 'contact.hours_body')}
                  >
                    {blockBody(
                      contentBlocks,
                      'contact.hours_body',
                      'Same-day dispatch on all orders placed before 3:00 PM.'
                    )}
                  </p>
                </div>
              </div>
            </div>

            {/* Right 7 Columns: Interactive Contact Form */}
            <div className="lg:col-span-7 bg-white rounded-2xl border border-zinc-200/90 p-6 sm:p-8 shadow-[0_12px_32px_rgba(15,15,20,0.04)]">
              {contactSubmitted ? (
                <div className="py-10 text-center space-y-4">
                  <div className="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto">
                    <CheckCircle2 className="w-6 h-6" />
                  </div>
                  <h2 className="text-xl font-extrabold text-zinc-950">
                    Message Received — We&apos;ll Reply Shortly
                  </h2>
                  <p className="text-xs sm:text-sm text-zinc-600 max-w-md mx-auto">
                    Thank you for contacting Heyraki, {contactForm.name || 'Friend'}. Our support team has received your inquiry regarding <span className="font-semibold text-zinc-900">{contactForm.topic}</span>.
                  </p>
                  <div className="pt-2">
                    <button
                      type="button"
                      onClick={() => {
                        setContactSubmitted(false);
                        setContactForm({
                          name: '',
                          email: '',
                          phone: '',
                          topic: 'Order & Sizing Support',
                          message: '',
                        });
                      }}
                      className="px-6 py-2.5 rounded-xl bg-zinc-950 text-white text-xs font-bold hover:bg-zinc-800 cursor-pointer"
                    >
                      Send Another Message
                    </button>
                  </div>
                </div>
              ) : (
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    if (!isValidPhone(contactForm.phone)) {
                      window.alert(PHONE_ERROR);
                      return;
                    }
                    setContactSubmitted(true);
                  }}
                  className="space-y-4"
                >
                  <div className="flex items-center gap-2 pb-3 border-b border-zinc-100">
                    <MessageSquare className="w-4 h-4 text-zinc-900" />
                    <h2
                      className="text-sm font-extrabold uppercase tracking-wider text-zinc-950"
                      style={blockStyle(contentBlocks, 'contact.form_title')}
                    >
                      {blockBody(contentBlocks, 'contact.form_title', 'Send Us a Message')}
                    </h2>
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-semibold text-zinc-700 mb-1">
                        Your Name
                      </label>
                      <input
                        type="text"
                        required
                        placeholder="e.g. Kavindu Perera"
                        value={contactForm.name}
                        onChange={(e) =>
                          setContactForm({ ...contactForm, name: e.target.value })
                        }
                        className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                      />
                    </div>

                    <div>
                      <label className="block text-xs font-semibold text-zinc-700 mb-1">
                        Email Address
                      </label>
                      <input
                        type="email"
                        required
                        placeholder="you@example.com"
                        value={contactForm.email}
                        onChange={(e) =>
                          setContactForm({ ...contactForm, email: e.target.value })
                        }
                        className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                      />
                    </div>
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-semibold text-zinc-700 mb-1">
                        Phone / WhatsApp Number
                      </label>
                      <input
                        type="tel"
                        inputMode="numeric"
                        required
                        pattern="\d{10}"
                        maxLength={10}
                        title={PHONE_ERROR}
                        placeholder="0771234567"
                        value={contactForm.phone}
                        onChange={(e) =>
                          setContactForm({
                            ...contactForm,
                            phone: sanitizePhoneInput(e.target.value),
                          })
                        }
                        className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                      />
                      <p className="mt-1 text-[11px] text-zinc-500">Exactly 10 digits</p>
                    </div>

                    <div>
                      <label className="block text-xs font-semibold text-zinc-700 mb-1">
                        Inquiry Topic
                      </label>
                      <select
                        value={contactForm.topic}
                        onChange={(e) =>
                          setContactForm({ ...contactForm, topic: e.target.value })
                        }
                        className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900 cursor-pointer"
                      >
                        <option value="Order & Sizing Support">Order & Sizing Support</option>
                        <option value="Custom Event & Crew T-Shirt Bulk Order">
                          Custom Event & Crew T-Shirt Bulk Order
                        </option>
                        <option value="14-Day Size Exchange Request">
                          14-Day Size Exchange Request
                        </option>
                        <option value="General Feedback & Inquiry">
                          General Feedback & Inquiry
                        </option>
                      </select>
                    </div>
                  </div>

                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">
                      Message
                    </label>
                    <textarea
                      rows={4}
                      required
                      placeholder="Tell us your order number, size question, or custom event T-shirt quantity..."
                      value={contactForm.message}
                      onChange={(e) =>
                        setContactForm({ ...contactForm, message: e.target.value })
                      }
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>

                  <button
                    type="submit"
                    className="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold transition-colors inline-flex items-center justify-center gap-2 cursor-pointer"
                  >
                    <Send className="w-3.5 h-3.5" />
                    <span>Send Message</span>
                  </button>
                </form>
              )}
            </div>
          </div>
        </main>
      )}

      {/* ===================================================================== */}
      {/* VIEW 8: WISHLIST / SAVED FAVOURITES VIEW                              */}
      {/* ===================================================================== */}
      {activeView === 'wishlist' && (
        <main className="flex-1 max-w-[1380px] w-full mx-auto px-4 sm:px-8 py-10">
          {/* Top Header Bar */}
          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-8 mb-8 border-b border-zinc-200/80">
            <div className="space-y-1.5">
              <p className="text-[11px] font-mono uppercase tracking-[0.22em] text-zinc-500">
                SAVED GARMENTS · PERSONAL ARCHIVE
              </p>
              <div className="flex items-center gap-3">
                <h1 className="text-2xl sm:text-4xl font-extrabold tracking-tight text-zinc-950">
                  Your Wishlist
                </h1>
                <span className="px-2.5 py-1 rounded-lg bg-zinc-950 text-white text-xs font-mono font-bold tabular-nums">
                  {wishlistProducts.length} {wishlistProducts.length === 1 ? 'Item' : 'Items'}
                </span>
              </div>
              <p className="text-xs sm:text-sm text-zinc-600">
                Inspect your saved 280 GSM heavyweight tees and activewear in 3D or move them directly to your shopping bag.
              </p>
            </div>

            <div className="flex flex-wrap items-center gap-3">
              {wishlistProducts.length > 0 && (
                <>
                  <button
                    type="button"
                    onClick={() => setFavourites([])}
                    className="px-4 py-2.5 rounded-xl border border-zinc-200/90 bg-white hover:border-zinc-900 text-xs font-semibold text-zinc-700 hover:text-zinc-950 transition-colors cursor-pointer whitespace-nowrap shrink-0"
                  >
                    Clear Wishlist
                  </button>
                  <button
                    type="button"
                    onClick={handleAddAllWishlistToCart}
                    className="px-5 py-2.5 rounded-xl bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold transition-colors flex items-center gap-2 shadow-xs cursor-pointer whitespace-nowrap shrink-0"
                  >
                    <ShoppingBag className="w-3.5 h-3.5" />
                    <span>Add All to Bag ({wishlistProducts.length})</span>
                  </button>
                </>
              )}
              <button
                type="button"
                onClick={() => navigateTo('shop')}
                className="px-5 py-2.5 rounded-xl border border-zinc-300 bg-white hover:border-zinc-950 text-xs font-bold text-zinc-950 transition-colors flex items-center gap-2 cursor-pointer whitespace-nowrap shrink-0"
              >
                <span>Continue Shopping</span>
                <ArrowRight className="w-3.5 h-3.5" />
              </button>
            </div>
          </div>

          {wishlistProducts.length === 0 ? (
            <div className="rounded-3xl border border-zinc-200/90 bg-white p-12 sm:p-16 text-center max-w-xl mx-auto my-6 shadow-[0_8px_24px_rgba(15,15,20,0.04)] space-y-4">
              <div className="w-14 h-14 rounded-2xl bg-zinc-100 flex items-center justify-center mx-auto">
                <Heart className="w-6 h-6 text-zinc-400" />
              </div>
              <div className="space-y-1.5">
                <h2 className="text-lg font-extrabold text-zinc-950">
                  Your wishlist is currently empty
                </h2>
                <p className="text-xs sm:text-sm text-zinc-600 leading-relaxed">
                  Tap the heart icon on any 280 GSM oversized t-shirt, acid-wash drop, or AeroGrid training tee to save your favourite pieces here.
                </p>
              </div>
              <div className="pt-2">
                <button
                  type="button"
                  onClick={() => {
                    resetCatalogFilters();
                    navigateTo('shop');
                  }}
                  className="px-7 py-3.5 rounded-xl bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold transition-colors inline-flex items-center gap-2 cursor-pointer"
                >
                  <span>Explore T-Shirt Catalog</span>
                  <ArrowRight className="w-4 h-4" />
                </button>
              </div>
            </div>
          ) : (
            <AnimatePresence mode="popLayout">
              <motion.div
                layout
                className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-7"
              >
                {wishlistProducts.map((product, idx) => {
                  const defaultQuickSize: SizeOption = product.availableSizes.includes('L')
                    ? 'L'
                    : product.availableSizes[0] || 'M';

                  return (
                    <motion.article
                      layout
                      key={product.id}
                      initial={{ opacity: 0, scale: 0.95, y: 16 }}
                      animate={{ opacity: 1, scale: 1, y: 0 }}
                      exit={{ opacity: 0, scale: 0.92 }}
                      transition={{
                        duration: 0.32,
                        delay: Math.min(idx * 0.04, 0.2),
                        ease: [0.16, 1, 0.3, 1],
                      }}
                      whileHover={{ y: -6 }}
                      className="group flex flex-col bg-white rounded-2xl border border-zinc-200/90 hover:border-zinc-900 overflow-hidden shadow-[0_8px_24px_rgba(15,15,20,0.04)] hover:shadow-[0_24px_48px_rgba(15,15,20,0.12)] transition-all duration-300"
                    >
                      {/* Product media viewport */}
                      <div
                        onClick={() => openProductDetail(product)}
                        className="aspect-[4/5] w-full bg-[#F5F3EE] overflow-hidden relative cursor-pointer border-b border-zinc-100"
                      >
                        <ProductMedia product={product} view="front" />

                        {/* Remove from Wishlist Button (Top-Left) */}
                        <button
                          type="button"
                          onClick={(e) => {
                            e.stopPropagation();
                            toggleFavourite(product.id);
                          }}
                          aria-label={`Remove ${product.name} from wishlist`}
                          title="Remove from Wishlist"
                          className="absolute top-3 left-3 z-20 w-8 h-8 rounded-full bg-white/90 hover:bg-white text-[#E11D48] border border-zinc-200/80 flex items-center justify-center shadow-xs transition-transform hover:scale-105 cursor-pointer"
                        >
                          <Heart className="w-4 h-4 fill-[#E11D48] text-[#E11D48]" />
                        </button>
                      </div>

                      {/* Card Details & Direct Add-to-Bag Controls */}
                      <div className="p-4 sm:p-5 flex-1 flex flex-col justify-between space-y-4">
                        <div className="space-y-1">
                          <div className="flex items-center justify-between text-[11px] font-mono text-zinc-500">
                            <span className="uppercase tracking-wider">
                              {product.tag} · {product.gsm}
                            </span>
                            <span>{product.fit}</span>
                          </div>

                          <button
                            type="button"
                            onClick={() => openProductDetail(product)}
                            className="text-left text-sm sm:text-[15px] font-bold text-zinc-950 group-hover:text-[#E11D48] transition-colors line-clamp-1 cursor-pointer"
                          >
                            {product.name}
                          </button>

                          <p className="text-xs text-zinc-500">
                            {product.colorName} · Sizes {product.availableSizes[0]}–
                            {product.availableSizes[product.availableSizes.length - 1]}
                          </p>
                        </div>

                        <div className="space-y-3 pt-3 border-t border-zinc-100">
                          <div className="flex items-center justify-between gap-2">
                            <span className="text-sm sm:text-base font-extrabold font-mono tabular-nums text-zinc-950">
                              {formatLKR(product.price)}
                            </span>

                            <button
                              type="button"
                              onClick={() => openProductDetail(product)}
                              className="text-xs font-bold text-zinc-700 hover:text-zinc-950 flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap shrink-0"
                            >
                              <span>Inspect 3D</span>
                              <ArrowRight className="w-3.5 h-3.5" />
                            </button>
                          </div>

                          <div className="flex items-center gap-2">
                            <button
                              type="button"
                              onClick={() => handleAddToCart(product, defaultQuickSize)}
                              className="flex-1 py-2.5 px-3.5 rounded-xl bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0"
                            >
                              <ShoppingBag className="w-3.5 h-3.5" />
                              <span>Move to Bag ({defaultQuickSize})</span>
                            </button>

                            <button
                              type="button"
                              onClick={() => toggleFavourite(product.id)}
                              aria-label="Remove item from wishlist"
                              className="p-2.5 rounded-xl border border-zinc-200 hover:border-zinc-900 text-zinc-500 hover:text-[#E11D48] transition-colors cursor-pointer shrink-0"
                              title="Remove from Wishlist"
                            >
                              <Trash2 className="w-4 h-4" />
                            </button>
                          </div>
                        </div>
                      </div>
                    </motion.article>
                  );
                })}
              </motion.div>
            </AnimatePresence>
          )}
        </main>
      )}

      {/* ===================================================================== */}
      {/* TRUST & SERVICE STRIP                                                 */}
      {/* ===================================================================== */}
      <section className="max-w-[1380px] w-full mx-auto px-4 sm:px-8 py-12">
        <div className="flex flex-wrap items-center justify-center gap-12 sm:gap-20">
          <div className="flex items-center gap-3.5">
            <Truck className="w-8 h-8 stroke-[1.5] text-zinc-900 shrink-0" />
            <div>
              <p className="text-xs font-bold tracking-wider uppercase text-zinc-950">
                FREE SHIPPING
              </p>
              <p className="text-xs text-zinc-600">On All Orders</p>
            </div>
          </div>

        </div>
      </section>

      {/* ===================================================================== */}
      {/* FOOTER (Matches bottom of all 5 pages of the PDF)                     */}
      {/* ===================================================================== */}
      <footer className="bg-[#EFECE6] border-t border-zinc-200/80 pt-14 pb-8 px-4 sm:px-8 mt-auto">
        <div className="max-w-[1380px] mx-auto flex flex-col justify-between space-y-12">
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 text-xs text-zinc-700">
            <div className="space-y-2.5">
              <span className="font-['Barlow_Condensed'] italic font-extrabold text-3xl text-zinc-950 block">
                heyraki
              </span>
              <p
                className="text-zinc-600 leading-relaxed max-w-xs"
                style={blockStyle(contentBlocks, 'footer.blurb')}
              >
                {blockBody(
                  contentBlocks,
                  'footer.blurb',
                  '280 GSM Heavyweight Box-Fit T-Shirts, Acid-Wash Street Tees & Kinetic Activewear. Designed in Colombo, Sri Lanka.'
                )}
              </p>
            </div>

            <div className="space-y-2">
              <p className="font-bold text-zinc-950 uppercase tracking-wider">Shop Categories</p>
              <ul className="space-y-1.5">
                {footerShopCategories.map((link) => (
                  <li key={link.key}>
                    <button
                      onClick={() =>
                        openShopWithFilter({
                          category: link.category,
                          subcategory: link.subcategory,
                        })
                      }
                      className="hover:underline cursor-pointer"
                    >
                      {link.label}
                    </button>
                  </li>
                ))}
              </ul>
            </div>

            <div className="space-y-2">
              <p className="font-bold text-zinc-950 uppercase tracking-wider">Shop Sub Categories</p>
              <ul className="space-y-1.5">
                {footerSeriesLinks.map((link) => (
                  <li key={link.key}>
                    <button
                      onClick={() =>
                        openShopWithFilter({
                          category: link.category,
                          subcategory: link.subcategory,
                        })
                      }
                      className="hover:underline cursor-pointer"
                    >
                      {link.label}
                    </button>
                  </li>
                ))}
              </ul>
            </div>

            <div className="space-y-2">
              <p className="font-bold text-zinc-950 uppercase tracking-wider">
                Company & Support
              </p>
              <ul className="space-y-1.5">
                <li>
                  <button
                    onClick={() => navigateTo('about')}
                    className="hover:underline cursor-pointer"
                  >
                    About Us
                  </button>
                </li>
                <li>
                  <button
                    onClick={() => navigateTo('contact')}
                    className="hover:underline cursor-pointer"
                  >
                    Contact Us
                  </button>
                </li>
                <li>
                  <button
                    onClick={() => navigateTo('teamwear')}
                    className="hover:underline cursor-pointer"
                  >
                    Custom Event T-Shirts
                  </button>
                </li>
                <li>
                  <button
                    onClick={() => navigateTo('teamwearCatalog')}
                    className="hover:underline cursor-pointer"
                  >
                    Teamwear Catalog
                  </button>
                </li>
                <li>
                  <button
                    onClick={() => navigateTo('wishlist')}
                    className="hover:underline cursor-pointer"
                  >
                    Saved Wishlist ({favourites.length})
                  </button>
                </li>
              </ul>
            </div>
          </div>

          {/* Exact Social Handles Row at bottom of PDF Pages 1–5 */}
          <div className="pt-8 border-t border-zinc-300/80 flex flex-wrap items-center justify-center gap-8 sm:gap-14 text-xs font-bold text-zinc-900">
            {([
              {
                key: 'footer.facebook',
                fallback: 'heyraki@Facebook.com',
                hover: 'hover:text-blue-700',
                icon: (
                  <span className="w-5 h-5 rounded-full bg-blue-600 text-white flex items-center justify-center font-serif font-bold text-xs">
                    f
                  </span>
                ),
              },
              {
                key: 'footer.instagram',
                fallback: 'heyraki@Instagram.com',
                hover: 'hover:text-pink-700',
                icon: (
                  <span className="w-5 h-5 rounded-md bg-gradient-to-tr from-amber-500 via-pink-600 to-purple-700 text-white flex items-center justify-center font-mono font-bold text-[10px]">
                    IG
                  </span>
                ),
              },
              {
                key: 'footer.tiktok',
                fallback: 'heyraki@tiktok.com',
                hover: 'hover:text-zinc-600',
                icon: (
                  <span className="w-5 h-5 rounded-full bg-zinc-950 text-white flex items-center justify-center font-mono font-bold text-[10px]">
                    TT
                  </span>
                ),
              },
            ] as const).map((social) => {
              const href = blockUrl(contentBlocks, social.key);
              return (
                <a
                  key={social.key}
                  href={href || `#${social.key.split('.')[1]}`}
                  {...(href
                    ? { target: '_blank', rel: 'noopener noreferrer' }
                    : {
                        onClick: (e: React.MouseEvent<HTMLAnchorElement>) => {
                          e.preventDefault();
                          navigateTo('about');
                        },
                      })}
                  className={`flex items-center gap-2 underline ${social.hover}`}
                >
                  {social.icon}
                  <span style={blockStyle(contentBlocks, social.key)}>
                    {blockBody(contentBlocks, social.key, social.fallback)}
                  </span>
                </a>
              );
            })}
          </div>
        </div>
      </footer>

      {teamwearPreorderOpen &&
        selectedTeamwear &&
        selectedTeamwear.show_preorder !== false && (
        <TeamwearPreorderModal
          item={selectedTeamwear}
          onClose={() => setTeamwearPreorderOpen(false)}
        />
      )}

      {/* ===================================================================== */}
      {/* MODAL 1 (PAGE 4 OF PDF): "Added To Cart" Confirmation Modal Overlay   */}
      {/* ===================================================================== */}
      {addedToCartModalItem && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4"
          role="dialog"
          aria-modal="true"
          aria-labelledby="added-to-cart-title"
        >
          <div className="relative w-full max-w-3xl bg-white rounded-2xl shadow-2xl p-6 sm:p-10 border border-zinc-200">
            {/* Top Header Row: "Added To Cart" + Circular (X) Close Button */}
            <div className="flex items-center justify-between mb-6">
              <h2 id="added-to-cart-title" className="text-sm sm:text-base font-bold text-zinc-950">
                Added To Cart
              </h2>
              <button
                type="button"
                onClick={() => setAddedToCartModalItem(null)}
                className="w-8 h-8 rounded-full border-2 border-zinc-900 flex items-center justify-center text-zinc-950 hover:bg-zinc-950 hover:text-white transition-colors cursor-pointer"
                aria-label="Close Added to Cart modal"
              >
                <X className="w-4 h-4 stroke-[2.5]" />
              </button>
            </div>

            {/* 2-Column Body matching Page 4 of PDF */}
            <div className="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
              {/* Left 6 Columns: Framed Product Thumbnail + Name + Description + Size */}
              <div className="md:col-span-6 flex gap-4 items-start">
                <div className="w-24 sm:w-28 aspect-[4/5] rounded-xl border border-zinc-200/90 bg-[#F3F0EA] shrink-0 overflow-hidden">
                  <ProductMedia
                    product={addedToCartModalItem.product}
                    view="front"
                    showSpecTag={false}
                  />
                </div>
                <div className="space-y-1.5">
                  <h3 className="text-sm font-bold text-zinc-950">
                    {addedToCartModalItem.product.name}
                  </h3>
                  <p className="text-[11px] text-zinc-600 leading-relaxed line-clamp-3">
                    {addedToCartModalItem.product.description}
                  </p>
                  <p className="text-xs font-semibold text-zinc-900 pt-1">
                    Size: {addedToCartModalItem.size}
                  </p>
                </div>
              </div>

              {/* Right 6 Columns: Your Cart Summary */}
              <div className="md:col-span-6 space-y-2.5 text-xs bg-zinc-50 rounded-xl p-4 border border-zinc-200/70">
                <p className="font-bold text-zinc-950">Your Cart</p>
                <p className="text-zinc-800">
                  {totalCartItems} {totalCartItems === 1 ? 'Item' : 'Items'}
                </p>
                <div className="flex items-center justify-between text-zinc-800">
                  <span>Total Product Cost:</span>
                  <span className="font-mono tabular-nums font-semibold">
                    {formatLKR(totalProductCost)}
                  </span>
                </div>
                <div className="flex items-center justify-between text-zinc-800">
                  <span>Total Delivery Cost:</span>
                  <span className="text-emerald-700 font-semibold">Free</span>
                </div>
                <hr className="border-zinc-200 my-2" />
                <div className="flex items-baseline justify-between pt-1">
                  <span className="font-bold text-zinc-950">Total</span>
                  <span className="text-base font-extrabold font-mono tabular-nums text-zinc-950">
                    {formatLKR(totalProductCost)}
                  </span>
                </div>
              </div>
            </div>

            {/* Action Buttons Below Modal */}
            <div className="mt-8 pt-5 border-t border-zinc-200 flex flex-wrap items-center justify-end gap-3">
              <button
                type="button"
                onClick={() => setAddedToCartModalItem(null)}
                className="px-6 py-2.5 rounded-xl border border-zinc-300 hover:border-zinc-900 text-xs font-bold text-zinc-950 hover:bg-zinc-50 cursor-pointer"
              >
                Continue Shopping
              </button>
              <button
                type="button"
                onClick={() => {
                  setAddedToCartModalItem(null);
                  navigateTo('cart');
                }}
                className="px-7 py-2.5 rounded-xl bg-zinc-950 text-white text-xs font-bold hover:bg-zinc-800 cursor-pointer"
              >
                View Bag & Checkout ({totalCartItems})
              </button>
            </div>
          </div>
        </div>
      )}

      {/* ===================================================================== */}
      {/* MODAL 3: SIZE GUIDE MODAL (per-product chart from Admin)              */}
      {/* ===================================================================== */}
      {pdpZoomIndex !== null && selectedProduct && (
        <div
          className="fixed inset-0 z-[85] flex items-center justify-center bg-black/80 p-4 sm:p-8"
          role="dialog"
          aria-modal="true"
          aria-label="Zoomed product image"
          onClick={() => {
            setPdpZoomIndex(null);
            setPdpZoomScaled(false);
          }}
        >
          <button
            type="button"
            onClick={() => {
              setPdpZoomIndex(null);
              setPdpZoomScaled(false);
            }}
            className="absolute top-4 right-4 w-10 h-10 rounded-full bg-white text-zinc-950 inline-flex items-center justify-center hover:bg-zinc-100 cursor-pointer"
            aria-label="Close zoom"
          >
            <X className="w-5 h-5" />
          </button>
          <p className="absolute top-5 left-4 sm:left-8 text-xs font-bold text-white/80">
            Click image to {pdpZoomScaled ? 'zoom out' : 'zoom in'}
          </p>
          <button
            type="button"
            className="max-w-[min(92vw,900px)] max-h-[85vh] w-full aspect-[3/4] rounded-2xl overflow-hidden bg-[#F3F0EA] cursor-zoom-in border border-white/20 shadow-2xl"
            onClick={(e) => {
              e.stopPropagation();
              setPdpZoomScaled((z) => !z);
            }}
          >
            <div
              className={`w-full h-full transition-transform duration-300 origin-center ${
                pdpZoomScaled ? 'scale-150 cursor-zoom-out' : 'scale-100'
              }`}
            >
              <ProductMedia
                product={selectedProduct}
                imageIndex={
                  getProductGalleryUrls(selectedProduct).length > 0 ? pdpZoomIndex : undefined
                }
                view={
                  (['front', 'back', 'detail'] as const)[Math.min(pdpZoomIndex, 2)]
                }
                objectFit="contain"
                showSpecTag={false}
              />
            </div>
          </button>
        </div>
      )}

      {teamwearZoomIndex !== null && selectedTeamwear && teamwearGalleryUrls[teamwearZoomIndex] && (
        <div
          className="fixed inset-0 z-[85] flex items-center justify-center bg-black/80 p-4 sm:p-8"
          role="dialog"
          aria-modal="true"
          aria-label="Zoomed teamwear image"
          onClick={() => {
            setTeamwearZoomIndex(null);
            setTeamwearZoomScaled(false);
          }}
        >
          <button
            type="button"
            onClick={() => {
              setTeamwearZoomIndex(null);
              setTeamwearZoomScaled(false);
            }}
            className="absolute top-4 right-4 w-10 h-10 rounded-full bg-white text-zinc-950 inline-flex items-center justify-center hover:bg-zinc-100 cursor-pointer"
            aria-label="Close zoom"
          >
            <X className="w-5 h-5" />
          </button>
          <p className="absolute top-5 left-4 sm:left-8 text-xs font-bold text-white/80">
            Click image to {teamwearZoomScaled ? 'zoom out' : 'zoom in'}
          </p>
          <button
            type="button"
            className="max-w-[min(92vw,900px)] max-h-[85vh] w-full aspect-[3/4] rounded-2xl overflow-hidden bg-[#F3F0EA] cursor-zoom-in border border-white/20 shadow-2xl"
            onClick={(e) => {
              e.stopPropagation();
              setTeamwearZoomScaled((z) => !z);
            }}
          >
            <div
              className={`w-full h-full transition-transform duration-300 origin-center ${
                teamwearZoomScaled ? 'scale-150 cursor-zoom-out' : 'scale-100'
              }`}
            >
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={teamwearGalleryUrls[teamwearZoomIndex]}
                alt={selectedTeamwear.name}
                className="h-full w-full object-contain"
              />
            </div>
          </button>
        </div>
      )}

      {sizeGuideOpen && selectedProduct && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
          <div className="bg-white border border-zinc-200 rounded-2xl shadow-2xl max-w-lg w-full p-6 space-y-4">
            <div className="flex items-center justify-between border-b border-zinc-200 pb-3">
              <div className="flex items-center gap-2 min-w-0">
                <Ruler className="w-4 h-4 text-zinc-900 shrink-0" />
                <h3 className="text-sm font-bold text-zinc-950 truncate">
                  {selectedProduct.sizeChart
                    ? `${selectedProduct.name} · Size chart (${selectedProduct.sizeChart.unit === 'cm' ? 'cm' : 'in'})`
                    : 'Size Guide'}
                </h3>
              </div>
              <button
                onClick={() => setSizeGuideOpen(false)}
                className="p-1 text-zinc-600 hover:text-zinc-950 cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            {selectedProduct.sizeChart &&
            selectedProduct.sizeChart.measures.length > 0 &&
            Object.keys(selectedProduct.sizeChart.rows || {}).length > 0 ? (
              <div className="overflow-x-auto">
                <table className="w-full text-xs text-left border-collapse font-mono tabular-nums">
                  <thead>
                    <tr className="border-b border-zinc-200 bg-zinc-50">
                      <th className="py-2.5 px-3">Size</th>
                      {selectedProduct.sizeChart.measures.map((measure) => (
                        <th key={measure} className="py-2.5 px-3">
                          {measure} ({selectedProduct.sizeChart?.unit === 'cm' ? 'cm' : 'in'})
                        </th>
                      ))}
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-zinc-100">
                    {(
                      ['XS', 'S', 'M', 'L', 'XL', '2XL'] as const
                    )
                      .filter((size) => selectedProduct.sizeChart?.rows?.[size])
                      .map((size) => (
                        <tr key={size}>
                          <td className="py-2 px-3 font-bold">{size}</td>
                          {selectedProduct.sizeChart!.measures.map((measure) => (
                            <td key={`${size}-${measure}`} className="py-2 px-3">
                              {selectedProduct.sizeChart!.rows?.[size]?.[measure] || '—'}
                            </td>
                          ))}
                        </tr>
                      ))}
                  </tbody>
                </table>
              </div>
            ) : (
              <p className="text-sm text-zinc-600 py-6 text-center">
                Size guide not set for this product.
              </p>
            )}
          </div>
        </div>
      )}

      {/* ===================================================================== */}
      {/* MODAL 4: IN-STORE AVAILABILITY CHECKER (Triggered from PDP)           */}
      {/* ===================================================================== */}
      {storeStockModalOpen && selectedProduct && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
          <div className="bg-white border border-zinc-200 rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4">
            <div className="flex items-center justify-between border-b border-zinc-200 pb-3">
              <div className="flex items-center gap-2">
                <MapPin className="w-4 h-4 text-zinc-900" />
                <h3 className="text-sm font-bold text-zinc-950">In-Store Stock Availability</h3>
              </div>
              <button
                onClick={() => setStoreStockModalOpen(false)}
                className="p-1 text-zinc-600 hover:text-zinc-950 cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <p className="text-xs text-zinc-700 font-medium">
              {selectedProduct.name} (Size {selectedSize})
            </p>
            {(() => {
              const onlineQty =
                selectedProduct.onlineSizeStocks?.[selectedSize] ??
                selectedProduct.storeStocks?.find((s) => s.isOnline)?.sizes?.[selectedSize] ??
                0;
              const physicalStores = (selectedProduct.storeStocks || []).filter((s) => !s.isOnline);
              return (
                <>
                  <p
                    className={`text-sm font-extrabold tabular-nums ${
                      onlineQty > 0 ? 'text-emerald-700' : 'text-rose-600'
                    }`}
                  >
                    Online stock:{' '}
                    {onlineQty > 0 ? `${onlineQty} available` : 'Out of stock'}
                  </p>

                  <div className="space-y-2.5 text-xs">
                    {physicalStores.length === 0 && (
                      <p className="text-zinc-500">No physical store stock listed for this product.</p>
                    )}
                    {physicalStores.map((store) => {
                      const qty = store.sizes?.[selectedSize] ?? 0;
                      return (
                        <div
                          key={store.storeId}
                          className="p-3.5 rounded-xl border border-zinc-200/90 bg-zinc-50/70 flex items-center justify-between"
                        >
                          <div>
                            <p className="font-bold text-zinc-950">{store.storeName}</p>
                            <p className="text-zinc-500">
                              {[store.address, store.city].filter(Boolean).join(', ') || 'Physical store'}
                            </p>
                          </div>
                          <span
                            className={`font-mono font-bold ${
                              qty > 0 ? 'text-emerald-700' : 'text-rose-600'
                            }`}
                          >
                            {qty > 0 ? `${qty} In Stock` : 'Out of stock'}
                          </span>
                        </div>
                      );
                    })}
                  </div>
                </>
              );
            })()}
          </div>
        </div>
      )}

      {/* ===================================================================== */}
      {/* MODAL 5: MEMBER REGISTER / LOGIN                                      */}
      {/* ===================================================================== */}
      {authModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
          <div className="bg-white border border-zinc-200 rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
            <div className="flex items-center justify-between border-b border-zinc-200 pb-3">
              <h3 className="text-sm font-bold text-zinc-950">
                Heyraki Member Account
              </h3>
              <button
                onClick={() => setAuthModalOpen(false)}
                className="p-1 text-zinc-600 hover:text-zinc-950 cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <div className="flex rounded-xl border border-zinc-200 overflow-hidden text-xs font-bold">
              <button
                type="button"
                onClick={() => {
                  setAuthMode('login');
                  setAuthError(null);
                }}
                className={`flex-1 py-2.5 cursor-pointer ${
                  authMode === 'login' ? 'bg-zinc-950 text-white' : 'bg-white text-zinc-600'
                }`}
              >
                Log in
              </button>
              <button
                type="button"
                onClick={() => {
                  setAuthMode('register');
                  setAuthError(null);
                }}
                className={`flex-1 py-2.5 cursor-pointer ${
                  authMode === 'register' ? 'bg-zinc-950 text-white' : 'bg-white text-zinc-600'
                }`}
              >
                Sign up
              </button>
            </div>

            <form onSubmit={(e) => void handleAuthSubmit(e)} className="space-y-3">
              {authMode === 'register' ? (
                <>
                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">Name</label>
                    <input
                      type="text"
                      required
                      value={authForm.name}
                      onChange={(e) => setAuthForm({ ...authForm, name: e.target.value })}
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">Email</label>
                    <input
                      type="email"
                      required
                      value={authForm.email}
                      onChange={(e) => setAuthForm({ ...authForm, email: e.target.value })}
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">Phone</label>
                    <input
                      type="tel"
                      required
                      inputMode="numeric"
                      value={authForm.phone}
                      onChange={(e) =>
                        setAuthForm({ ...authForm, phone: sanitizePhoneInput(e.target.value) })
                      }
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">WhatsApp</label>
                    <input
                      type="tel"
                      required
                      inputMode="numeric"
                      value={authForm.whatsapp}
                      onChange={(e) =>
                        setAuthForm({ ...authForm, whatsapp: sanitizePhoneInput(e.target.value) })
                      }
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">Password</label>
                    <input
                      type="password"
                      required
                      minLength={8}
                      value={authForm.password}
                      onChange={(e) => setAuthForm({ ...authForm, password: e.target.value })}
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">Confirm password</label>
                    <input
                      type="password"
                      required
                      minLength={8}
                      value={authForm.password_confirmation}
                      onChange={(e) =>
                        setAuthForm({ ...authForm, password_confirmation: e.target.value })
                      }
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>
                </>
              ) : (
                <>
                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">Email</label>
                    <input
                      type="email"
                      required
                      value={authForm.email}
                      onChange={(e) => setAuthForm({ ...authForm, email: e.target.value })}
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-zinc-700 mb-1">Password</label>
                    <input
                      type="password"
                      required
                      value={authForm.password}
                      onChange={(e) => setAuthForm({ ...authForm, password: e.target.value })}
                      className="w-full px-3.5 py-2.5 text-xs rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:outline-none focus:border-zinc-900"
                    />
                  </div>
                </>
              )}

              {authError ? (
                <p className="text-xs text-rose-600 font-medium">{authError}</p>
              ) : null}

              <button
                type="submit"
                disabled={authSubmitting}
                className="w-full py-3 bg-zinc-950 text-white text-xs font-bold rounded-xl hover:bg-zinc-800 cursor-pointer disabled:opacity-60"
              >
                {authSubmitting
                  ? 'Please wait…'
                  : authMode === 'register'
                    ? 'Create account'
                    : 'Log in'}
              </button>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}

