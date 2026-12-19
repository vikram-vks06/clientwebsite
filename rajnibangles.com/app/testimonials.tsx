'use client';

import {useRef, useState} from 'react';
import type {CmsReview} from './cms';

type Props = {eyebrow: string; title: string; description: string; reviews: CmsReview[]};

export default function Testimonials({eyebrow, title, description, reviews}: Props) {
  const [active, setActive] = useState(0);
  const touchStart = useRef<{x: number; y: number} | null>(null);
  const current = Math.min(active, Math.max(0, reviews.length - 1));
  const move = (direction: number) => setActive((current + direction + reviews.length) % reviews.length);

  return <section className="section reviews-section" aria-label={title || 'Testimonials'}>
    <div className="container reviews-layout">
      <div className="reviews-intro">
        {eyebrow && <span className="reviews-eyebrow">{eyebrow}</span>}
        {title && <h2>{title}</h2>}
        {description && <p>{description}</p>}
        {reviews.length > 1 && <div className="reviews-controls">
          <button type="button" onClick={() => move(-1)} aria-label="Previous testimonial">&#8592;</button>
          <button type="button" onClick={() => move(1)} aria-label="Next testimonial">&#8594;</button>
          <span className="reviews-count" aria-live="polite">{String(current + 1).padStart(2, '0')} <span>/</span> {String(reviews.length).padStart(2, '0')}</span>
        </div>}
      </div>
      {reviews.length > 0 && <div className="reviews-carousel" aria-roledescription="carousel" aria-label={title || 'Customer testimonials'} onTouchStart={event => {const touch = event.touches[0]; touchStart.current = {x: touch.clientX, y: touch.clientY};}} onTouchEnd={event => {const start = touchStart.current; touchStart.current = null; if (!start || reviews.length < 2) return; const touch = event.changedTouches[0]; const dx = touch.clientX - start.x; const dy = touch.clientY - start.y; if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) move(dx < 0 ? 1 : -1);}}>
        <div className="reviews-track" style={{transform: `translateX(-${current * 100}%)`}}>
          {reviews.map((review, index) => {
            const rating = Math.max(0, Math.min(5, Math.round(Number(review.rating) || 0)));
            const image = review.image_url && (/^https?:\/\//i.test(review.image_url) || (review.image_url.startsWith('/') && !review.image_url.startsWith('//'))) ? review.image_url : null;
            return <article className="reviews-slide" key={review.id} aria-hidden={index !== current} aria-label={`${index + 1} of ${reviews.length}`}>
              <div className="reviews-card">
                <span className="reviews-quote-mark" aria-hidden="true">“</span>
                <div className="reviews-stars" aria-label={`${rating} out of 5 stars`}>{'★'.repeat(rating)}{'☆'.repeat(5 - rating)}</div>
                <blockquote>{review.review}</blockquote>
                <div className="reviews-author">{image ? <img src={image} alt="" loading="lazy"/> : <span className="reviews-avatar">{review.name.charAt(0)}</span>}<div><strong>{review.name}</strong>{review.role && <span>{review.role}</span>}</div></div>
              </div>
            </article>;
          })}
        </div>
        {reviews.length > 1 && <div className="reviews-dots" aria-label="Choose testimonial">{reviews.map((review, index) => <button key={review.id} type="button" className={index === current ? 'is-active' : ''} aria-label={`Show testimonial ${index + 1}`} aria-current={index === current ? 'true' : undefined} onClick={() => setActive(index)}/>)}</div>}
      </div>}
    </div>
  </section>;
}
