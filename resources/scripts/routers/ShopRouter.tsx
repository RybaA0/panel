import React from 'react';
import { NavLink, Route, Switch } from 'react-router-dom';
import NavigationBar from '@/components/NavigationBar';
import { NotFound } from '@/components/elements/ScreenBlock';
import TransitionRouter from '@/TransitionRouter';
import SubNavigation from '@/components/elements/SubNavigation';
import PaymentContainer from '@/components/shop/PaymentContainer';
import CategoriesContainer from '@/components/shop/CategoriesContainer';
import GamesContainer from '@/components/shop/GamesContainer';
import PaymentCancelled from '@/components/shop/payment/PaymentCancelled';
import ShopPersonalContainer from '@/components/shop/ShopPersonalContainer';
import AffiliateContainer from '@/components/shop/affilate/AffiliateContainer';
import { useLocation } from 'react-router';
import Spinner from '@/components/elements/Spinner';
import { useNavbar } from '@/context/NavbarContext';

export default () => {
    const location = useLocation();
    const { isCollapsed, isMobile } = useNavbar();

    // On mobile: no left margin (navbar is overlay)
    // On desktop: margin equals sidebar width (collapsed = 64px / expanded = 256px)
    const marginLeft = isMobile ? '0' : isCollapsed ? '64px' : '256px';

    return (
        <>
            <NavigationBar />
            <div style={{ marginLeft, minHeight: '100vh', transition: 'margin-left 0.3s' }}>
                {location.pathname.startsWith('/shop') &&
                    <SubNavigation>
                        <div>
                        </div>
                    </SubNavigation>
                }
                <TransitionRouter>
                <React.Suspense fallback={<Spinner centered />}>
                    <Switch location={location}>
                        <Route path={'/shop'} exact>
                            <CategoriesContainer />
                        </Route>
                        <Route path={'/shop/payments'} exact>
                            <PaymentContainer />
                        </Route>
                        <Route path={'/shop/payments/:provider/success/:sessionId'} exact>
                            <PaymentContainer />
                        </Route>
                        <Route path={'/shop/payments/:provider/cancelled'} exact>
                            <PaymentCancelled />
                        </Route>
                        <Route path={'/shop/personal'} exact>
                            <ShopPersonalContainer />
                        </Route>
                        <Route path={'/shop/affiliate'} exact>
                            <AffiliateContainer />
                        </Route>
                        <Route path={'/shop/:category'} exact>
                            <GamesContainer />
                        </Route>
                        <Route path={'*'}>
                            <NotFound />
                        </Route>
                    </Switch>
                </React.Suspense>
                </TransitionRouter>
            </div>
        </>
    );
};
