/******/ (() => { // webpackBootstrap
/******/ 	"use strict";

;// external "wp.element"
const external_wp_element_namespaceObject = wp.element;
;// ./assets/jsx/workflows-list/copy-workflow/index.jsx

var CopyWorkflowHandler = function CopyWorkflowHandler() {
  var handleCopyClick = (0,external_wp_element_namespaceObject.useCallback)(function (e) {
    e.preventDefault();
    var form = e.target.closest('form');
    if (form) {
      form.submit();
    }
  }, []);
  (0,external_wp_element_namespaceObject.useEffect)(function () {
    var copyLinks = document.querySelectorAll('.pp-future-workflow-copy');
    copyLinks.forEach(function (link) {
      link.addEventListener('click', handleCopyClick);
    });
    return function () {
      copyLinks.forEach(function (link) {
        link.removeEventListener('click', handleCopyClick);
      });
    };
  }, [handleCopyClick]);
  return null;
};
document.addEventListener('DOMContentLoaded', function () {
  var root = (0,external_wp_element_namespaceObject.createRoot)(document.createElement('div'));
  root.render(/*#__PURE__*/React.createElement(CopyWorkflowHandler, null));
});
/******/ })()
;
//# sourceMappingURL=workflowsListCopyWorkflow.js.map