import './application-form-builder';
import './password-visibility';
import './applicant-application';

const portalDestination = document.querySelector('[data-portal-loading] a');

if (portalDestination) {
    window.setTimeout(() => window.location.replace(portalDestination.href), 850);
}
