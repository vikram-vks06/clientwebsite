import type { Metadata } from 'next';
import {
  getPageLayout,
  getHomeCatalog,
  getCmsVideos,
  getCmsHeroSlides,
  getCmsReviews,
} from './cms';
import HomeSections from './home-sections';

export const dynamic = 'force-dynamic';

export async function generateMetadata(): Promise<Metadata> {
  try {
    const page = await getPageLayout('index');
    if (!page) {
      return {
        title: 'Rajni Bangles',
        alternates: { canonical: '/' },
      };
    }
    return {
      title: page.seo_title ? { absolute: page.seo_title } : page.title || 'Rajni Bangles',
      description: page.seo_description || undefined,
      alternates: { canonical: '/' },
    };
  } catch {
    return {
      title: 'Rajni Bangles',
      alternates: { canonical: '/' },
    };
  }
}

export default async function Home() {
  const [pageRes, catalogRes, videosRes, slidesRes, reviewsRes] = await Promise.allSettled([
    getPageLayout('index'),
    getHomeCatalog(),
    getCmsVideos(),
    getCmsHeroSlides(),
    getCmsReviews(),
  ]);

  const page = pageRes.status === 'fulfilled' ? pageRes.value : null;
  const catalog =
    catalogRes.status === 'fulfilled' && catalogRes.value
      ? catalogRes.value
      : { categories: [], products: [] };
  const videos = videosRes.status === 'fulfilled' ? videosRes.value : [];
  const slides = slidesRes.status === 'fulfilled' ? slidesRes.value : [];
  const reviews = reviewsRes.status === 'fulfilled' ? reviewsRes.value : [];

  const title = page?.title || 'Rajni Bangles';
  const sections = Array.isArray(page?.sections) ? page.sections : [];

  return (
    <main className="w-full">
      <h1 className="sr-only">{title}</h1>
      <HomeSections
        sections={sections}
        categories={catalog.categories}
        products={catalog.products}
        videos={videos}
        slides={slides}
        reviews={reviews}
      />
    </main>
  );
}