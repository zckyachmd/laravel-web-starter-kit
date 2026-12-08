import { Toaster } from 'sonner';
import './sonner.css';

export { toast } from 'sonner';

export function ReactToaster({ label, closeLabel }: { label: string; closeLabel: string }) {
    return <Toaster
        className="react-toaster"
        position="bottom-right"
        visibleToasts={3}
        closeButton
        containerAriaLabel={label}
        offset={24}
        mobileOffset={{ bottom: 'max(16px, env(safe-area-inset-bottom))', left: 16, right: 16 }}
        toastOptions={{ closeButtonAriaLabel: closeLabel }}
    />;
}
