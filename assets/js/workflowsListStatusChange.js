/******/ (() => { // webpackBootstrap
/******/ 	"use strict";

;// external "wp.element"
const external_wp_element_namespaceObject = wp.element;
;// ./assets/jsx/workflows-list/status-change/index.jsx

var StatusChangeHandler = function StatusChangeHandler() {
  var handleStatusChangeClick = (0,external_wp_element_namespaceObject.useCallback)(function (e) {
    e.preventDefault();
    var form = e.target.closest('form');
    if (form) {
      form.submit();
    }
  }, []);
  (0,external_wp_element_namespaceObject.useEffect)(function () {
    var statusLinks = document.querySelectorAll('.pp-future-workflow-status-change');
    statusLinks.forEach(function (link) {
      link.addEventListener('click', handleStatusChangeClick);
    });
    return function () {
      statusLinks.forEach(function (link) {
        link.removeEventListener('click', handleStatusChangeClick);
      });
    };
  }, [handleStatusChangeClick]);
  return null;
};
document.addEventListener('DOMContentLoaded', function () {
  var root = (0,external_wp_element_namespaceObject.createRoot)(document.createElement('div'));
  root.render(/*#__PURE__*/React.createElement(StatusChangeHandler, null));
});
/******/ })()
;
//# sourceMappingURL=workflowsListStatusChange.js.map