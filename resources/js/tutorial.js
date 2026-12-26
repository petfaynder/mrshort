/**
 * MRShort Dashboard Tutorial
 * Interactive onboarding tutorial using Shepherd.js
 */

import Shepherd from 'shepherd.js';
import 'shepherd.js/dist/css/shepherd.css';

if (window.showTutorial) {
    if (document.readyState !== 'loading') {
        initTutorial();
    } else {
        document.addEventListener('DOMContentLoaded', initTutorial, { once: true });
    }
}

function setMobileSidebarOpen(open) {
    if (window.innerWidth >= 1024) return;
    const aside = document.getElementById('dashboard-aside');
    const backdrop = document.getElementById('sidebar-backdrop');
    if (aside) aside.classList.toggle('sidebar-open', open);
    if (backdrop) backdrop.classList.toggle('sidebar-open', open);
    document.body.classList.toggle('sidebar-open', open);
}

function ensureElementVisible(selector) {
    if (!selector) return true;
    const el = document.querySelector(selector);
    if (!el) return false;

    const aside = document.getElementById('dashboard-aside');
    if (aside && aside.contains(el)) {
        setMobileSidebarOpen(true);

        // Expand parent sidebar dropdown if target link is inside a collapsed menu
        const parentUl = el.closest('ul[x-show]');
        if (parentUl && parentUl.offsetParent === null) {
            const toggleBtn = parentUl.previousElementSibling;
            if (toggleBtn && toggleBtn.tagName === 'BUTTON') {
                toggleBtn.click();
            }
        }
    } else {
        setMobileSidebarOpen(false);
    }

    return true;
}

function initTutorial() {
    if (window.__mrshortTourStarted) return;
    window.__mrshortTourStarted = true;

    const tour = new Shepherd.Tour({
        useModalOverlay: true,
        defaultStepOptions: {
            cancelIcon: {
                enabled: true
            },
            classes: 'shepherd-theme-custom',
            scrollTo: { behavior: 'smooth', block: 'center' },
            modalOverlayOpeningPadding: 10,
            modalOverlayOpeningRadius: 12,
        }
    });

    const candidateSteps = [
        {
            id: 'welcome',
            selector: '[data-tutorial="header"]',
            on: 'bottom',
            title: '👋 Welcome to MRShort!',
            text: '<p>Welcome to your publisher dashboard! This quick tour shows you how to shorten links, track traffic, and get paid.</p><p style="margin-top: 8px; opacity: 0.7; font-size: 0.85rem;">Takes less than 2 minutes. Let\'s jump in!</p>',
        },
        {
            id: 'gamification-widgets',
            selector: '[data-tutorial="gamification-widgets"]',
            on: 'bottom',
            title: '🔥 Your Activity Hub',
            text: '<p>Boost your rewards every day:</p><ul style="margin: 8px 0; padding-left: 20px; list-style: disc;"><li><strong>Login Streak</strong> - Keep your daily streak active</li><li><strong>Daily Challenges</strong> - Complete tasks for bonus points</li><li><strong>Weekly Competition</strong> - Climb the publisher rankings</li></ul>',
        },
        {
            id: 'shortener',
            selector: '[data-tutorial="shortener"]',
            on: 'bottom',
            title: '✂️ Create Short Links',
            text: '<p>Paste any destination URL here and click <strong>\'Shrink Now\'</strong> (or open <strong>Advanced Options</strong> for custom aliases, passwords, domains, and ad levels).</p><p style="margin-top: 8px; opacity: 0.7; font-size: 0.85rem;">Share your short links anywhere — every verified view earns revenue!</p>',
        },
        {
            id: 'date-filter',
            selector: '[data-tutorial="date-filter"]',
            on: 'left',
            title: '📅 Filter by Month',
            text: '<p>Switch between <strong>monthly periods</strong> to review your clicks, paid views, referral commissions, and daily chart trends.</p>',
        },
        {
            id: 'stats',
            selector: '[data-tutorial="stats"]',
            on: 'bottom',
            title: '📊 Key Metrics',
            text: '<p>Monitor your core KPIs:</p><ul style="margin: 8px 0; padding-left: 20px; list-style: disc;"><li><strong>Total & Paid Views</strong> - Monetized traffic volume</li><li><strong>Total Earnings</strong> - Link revenue earned</li><li><strong>Referral Earnings</strong> - Lifetime affiliate commissions</li><li><strong>Average CPM</strong> - Revenue per 1,000 paid views</li></ul>',
        },
        {
            id: 'chart',
            selector: '[data-tutorial="chart"]',
            on: 'top',
            title: '📈 Earnings Chart',
            text: '<p>Visualize daily <strong>views, earnings, and CPM</strong> across the selected month.</p><p style="margin-top: 8px; opacity: 0.7; font-size: 0.85rem;">Hover any day on the chart to inspect exact figures.</p>',
        },
        {
            id: 'performance',
            selector: '[data-tutorial="performance"]',
            on: 'top',
            title: '🎯 Goals & Top Countries',
            text: '<p>Track your monthly progress:</p><ul style="margin: 8px 0; padding-left: 20px; list-style: disc;"><li><strong>Earnings Goal</strong> - Set a personal monthly target</li><li><strong>Top Viewed Countries</strong> - See where your audience is located</li></ul>',
        },
        {
            id: 'recent-links',
            selector: '[data-tutorial="recent-links"]',
            on: 'top',
            title: '🔗 Recent Links',
            text: '<p>Quickly copy your latest short links, jump to per-link analytics, or manage links right from your overview.</p>',
        },
        {
            id: 'suggestions',
            selector: '[data-tutorial="suggestions"]',
            on: 'top',
            title: '💡 Optimization Tips',
            text: '<p>Actionable publisher tips to help you grow click-through rates and maximize your effective CPM.</p>',
        },
        {
            id: 'payment-activity',
            selector: '[data-tutorial="payment-activity"]',
            on: 'top',
            title: '💰 Payout Progress & Activity',
            text: '<p>Check how close your balance is to the minimum payout threshold and view your latest account activity.</p>',
        },
        {
            id: 'nav-links',
            selector: '[data-tutorial="nav-links"]',
            on: 'right',
            title: '🔗 Manage Links',
            text: '<p>Search, filter, generate QR codes, password-protect, bulk hide, or edit all your shortened links.</p>',
        },
        {
            id: 'nav-withdrawals',
            selector: '[data-tutorial="nav-withdrawals"]',
            on: 'right',
            title: '💸 Withdrawals',
            text: '<p>Request payouts once you reach the minimum threshold via PayPal, Crypto (USDT/BTC/LTC), Bank Transfer, or Papara.</p>',
        },
        {
            id: 'nav-tools',
            selector: '[data-tutorial="nav-tools"]',
            on: 'right',
            title: '🛠️ Publisher Tools',
            text: '<p>Automate link monetization:</p><ul style="margin: 8px 0; padding-left: 20px; list-style: disc;"><li><strong>API Tokens & Explorer</strong></li><li><strong>Mass Shortener & Dead Link Checker</strong></li><li><strong>Full Page Script & 1-Click Bookmarklet</strong></li></ul>',
        },
        {
            id: 'nav-campaigns',
            selector: '[data-tutorial="nav-campaigns"]',
            on: 'right',
            title: '📢 Ad Campaigns',
            text: '<p>Launch and manage your own advertising campaigns across the MRShort publisher network.</p>',
        },
        {
            id: 'nav-referrals',
            selector: '[data-tutorial="nav-referrals"]',
            on: 'right',
            title: '👥 Referrals',
            text: '<p>Invite fellow publishers using your referral link or affiliate banners and earn lifetime commission on their earnings!</p>',
        },
        {
            id: 'nav-reports',
            selector: '[data-tutorial="nav-reports"]',
            on: 'right',
            title: '📊 Detailed Reports',
            text: '<p>Explore geographic heatmaps, device/OS/browser breakdowns, referring domains, and export CSV reports.</p>',
        },
        {
            id: 'nav-gamification',
            selector: '[data-tutorial="nav-gamification"]',
            on: 'right',
            title: '🏆 Gamification Hub',
            text: '<p>Unlock Daily Spins, Mystery Boxes, Battle Pass tiers, VIP perks, Teams, Achievements, and Inventory boosts!</p>',
        },
        {
            id: 'nav-contact',
            selector: '[data-tutorial="nav-contact"]',
            on: 'right',
            title: '💬 Help & Support',
            text: '<p>Need assistance? Open a support ticket anytime and track replies directly in your dashboard.</p>',
        },
        {
            id: 'nav-settings',
            selector: '[data-tutorial="nav-settings"]',
            on: 'right',
            title: '⚙️ Account Settings',
            text: '<p>Manage your account preferences:</p><ul style="margin: 8px 0; padding-left: 20px; list-style: disc;"><li><strong>Payment Details</strong> - Default payout method</li><li><strong>Profile & Security</strong> - Password & active browser sessions</li><li><strong>Telegram Bonus & Theme</strong> - Light/Dark mode & privacy</li></ul>',
        },
        {
            id: 'complete',
            selector: null,
            title: '🎉 You\'re All Set!',
            text: '<p style="font-size: 1.05rem;">You\'re ready to start earning with MRShort!</p><p style="margin-top: 12px;"><strong>Quick Start Checklist:</strong></p><ul style="margin: 8px 0; padding-left: 20px; list-style: disc;"><li>Shorten your first link</li><li>Set your default payout method in Settings</li><li>Share your links & watch real-time analytics</li></ul>',
        }
    ];

    // Dynamically filter steps whose target selector exists in the current DOM
    const activeSteps = candidateSteps.filter(step => {
        if (!step.selector) return true;
        return Boolean(document.querySelector(step.selector));
    });

    if (activeSteps.length === 0) return;

    const totalSteps = activeSteps.length;

    function createButtons(stepNumber, isFirst, isLast) {
        const buttons = [];
        if (!isLast) {
            buttons.push({
                text: 'Skip Tour',
                action: () => skipTutorial(tour),
                classes: 'shepherd-button-skip'
            });
        }
        if (!isFirst) {
            buttons.push({
                text: '← Back',
                action: tour.back,
                classes: 'shepherd-button-secondary'
            });
        }
        if (isLast) {
            buttons.push({
                text: 'Start Earning! 🚀',
                action: () => completeTutorial(tour),
                classes: 'shepherd-button-primary'
            });
        } else {
            buttons.push({
                text: `Next (${stepNumber}/${totalSteps}) →`,
                action: tour.next,
                classes: 'shepherd-button-primary'
            });
        }
        return buttons;
    }

    activeSteps.forEach((step, idx) => {
        const stepNumber = idx + 1;
        const isFirst = idx === 0;
        const isLast = idx === totalSteps - 1;

        const config = {
            id: step.id,
            title: step.title,
            text: step.text,
            buttons: createButtons(stepNumber, isFirst, isLast),
            beforeShowPromise: () => new Promise(resolve => {
                ensureElementVisible(step.selector);
                setTimeout(resolve, 120);
            }),
        };

        if (step.selector) {
            config.attachTo = {
                element: step.selector,
                on: step.on || 'bottom',
            };
        }

        tour.addStep(config);
    });

    tour.on('cancel', () => {
        setMobileSidebarOpen(false);
        saveTutorialStatus();
    });

    tour.start();
}

async function completeTutorial(tour) {
    setMobileSidebarOpen(false);
    tour.complete();
    await saveTutorialStatus();
}

async function skipTutorial(tour) {
    setMobileSidebarOpen(false);
    tour.cancel();
}

async function saveTutorialStatus() {
    if (!window.tutorialCompleteUrl) return;
    try {
        const response = await fetch(window.tutorialCompleteUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({})
        });

        if (!response.ok) {
            console.error('Failed to save tutorial status');
        }
    } catch (error) {
        console.error('Error saving tutorial status:', error);
    }
}
