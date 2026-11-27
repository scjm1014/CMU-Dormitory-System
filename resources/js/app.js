import './application-form-builder';
import './password-visibility';

const portalDestination = document.querySelector('[data-portal-loading] a');

if (portalDestination) {
    window.setTimeout(() => window.location.replace(portalDestination.href), 850);
}
