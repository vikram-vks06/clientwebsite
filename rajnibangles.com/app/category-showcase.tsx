'use client';

import {useState} from 'react';
import type {CmsCategory} from './cms';

type Props = {
  data: Record<string, unknown>;
  categories: CmsCategory[];
};

const text = (data: Props['data'], key: string) =>
  typeof data[key] === 'string' ? data[key] as string : '';

function safeLink(value: string) {
  return /^https?:\/\//i.test(value) || (value.startsWith('/') && !value.startsWith('//')) || value.startsWith('#')
    ? value
    : '/categories';
}

export default function CategoryShowcase({data, categories}: Props) {
  const [activeId, setActiveId] = useState(categories[0]?.id ?? null);
  const activeCategory = categories.find(category => category.id === activeId) ?? categories[0];
  const buttonLabel = text(data, 'button_label');
  const buttonUrl = safeLink(text(data, 'button_url'));

  return (
    <section className="section collection-section" id="collections">
      <div className="container collection-layout">
        <div className="collection-feature-column">
          <header className="collection-intro">
            {text(data, 'eyebrow') && <div className="subtitle">{text(data, 'eyebrow')}</div>}
            <h2>{text(data, 'title')}</h2>
            <div className="divider" />
            {text(data, 'description') && <p>{text(data, 'description')}</p>}
          </header>

          {activeCategory && (
            <article className="collection-feature" aria-live="polite">
              <div className="collection-feature-image">
                {activeCategory.image
                  ? <img src={activeCategory.image} alt={activeCategory.name} />
                  : <div className="collection-image-placeholder"><i className="fas fa-gem" aria-hidden="true" /></div>}
              </div>
              <span className="collection-feature-badge"><i className="fas fa-star" aria-hidden="true" /> Featured collection</span>
              <div className="collection-feature-content">
                <h3>{activeCategory.name}</h3>
                <p>{activeCategory.description || `Explore our ${activeCategory.name} collection, curated for every occasion.`}</p>
                <a href={`/products?category=${encodeURIComponent(activeCategory.id)}`} className="collection-explore-link">
                  Explore collection <i className="fas fa-arrow-right" aria-hidden="true" />
                </a>
              </div>
            </article>
          )}
        </div>

        <div className="collection-categories-column">
          <div className="collection-category-grid" aria-label="All collections">
            {categories.map(category => {
              const isActive = category.id === activeCategory?.id;
              return (
                <a
                  key={category.id}
                  href={`/products?category=${encodeURIComponent(category.id)}`}
                  className={`collection-category-tile${isActive ? ' active' : ''}`}
                  aria-current={isActive ? 'true' : undefined}
                  onMouseEnter={() => setActiveId(category.id)}
                  onFocus={() => setActiveId(category.id)}
                >
                  {category.image
                    ? <img src={category.image} alt="" loading="lazy" />
                    : <span className="collection-image-placeholder"><i className="fas fa-gem" aria-hidden="true" /></span>}
                  <span className="collection-category-name">{category.name}</span>
                  <i className="fas fa-arrow-right collection-category-arrow" aria-hidden="true" />
                </a>
              );
            })}
          </div>
          {buttonLabel && (
            <a href={buttonUrl} className="collection-all-link">
              {buttonLabel} <i className="fas fa-arrow-right" aria-hidden="true" />
            </a>
          )}
        </div>
      </div>
    </section>
  );
}
