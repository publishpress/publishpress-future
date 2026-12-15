import { Icon } from '@wordpress/components';

/** Sparkle icon marking AI features. */
export default function AiIcon({ size = 24 }) {
    return <Icon size={size} icon={
        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
            <path d="M11 3l1.8 4.9L18 9.7l-5.2 1.8L11 16.5l-1.8-5L4 9.7l5.2-1.8L11 3zm7 10l.9 2.4 2.4.9-2.4.9L18 19.6l-.9-2.4-2.4-.9 2.4-.9L18 13z" />
        </svg>
    } />;
}
