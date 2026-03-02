(function () {
  'use strict';

  if (typeof navigator === 'undefined') {
    return;
  }

  if (!navigator.modelContext) {
    var tools = [];

    navigator.modelContext = {
      registerTool: function (tool) {
        if (!tool || !tool.name || typeof tool.execute !== 'function') {
          throw new Error('Invalid tool definition');
        }
        tools.push(tool);
      },
      listTools: function () {
        return tools.slice();
      }
    };
  }
})();
