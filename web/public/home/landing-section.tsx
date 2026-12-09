import type { ReactNode } from 'react';
import { LandingHero, type LandingPage } from './landing-intro';

export function LandingSection({ copy, brandMark }: { copy: LandingPage; brandMark: ReactNode }) {
    return <section className="public-hero" aria-labelledby="landing-title">
        <div className="public-hero__body" data-react-landing-intro="" data-landing-hero-build="">
            <LandingHero copy={copy} />
        </div>
        <div className="public-hero__artwork" aria-hidden="true">
            <div className="public-hero__emblem">{brandMark}</div>
        </div>
    </section>;
}
