(async function () {
  'use strict';

  if (document.readyState === 'loading') {
    await new Promise((resolve) => document.addEventListener('DOMContentLoaded', resolve, { once: true }));
  }

  if (!navigator.modelContext || typeof navigator.modelContext.registerTool !== 'function') {
    console.error('[Simple MCP] navigator.modelContext.registerTool is not available.');
    return;
  }

  const { configUrl, nonce, restUrl } = window.rexteaSmwfwConfig || {};
  if (!configUrl || !restUrl) {
    console.error('[Simple MCP] Missing required configuration URLs.');
    return;
  }

  let config;
  try {
    const response = await fetch(configUrl, {
      headers: { 'X-WP-Nonce': nonce || '' }
    });
    if (!response.ok) {
      throw new Error(`Config request failed: ${response.status} ${response.statusText}`);
    }
    config = await response.json();
  } catch (error) {
    console.error('[Simple MCP] Failed to load config:', error);
    return;
  }

  const rootRestUrl = new URL(restUrl, window.location.origin).toString();

  function stripHtml(html) {
    if (!html) {
      return '';
    }
    const temp = document.createElement('div');
    temp.innerHTML = html;
    return (temp.textContent || temp.innerText || '').trim();
  }

  function toToolResult(data) {
    return { content: [{ type: 'text', text: JSON.stringify(data) }] };
  }

  function toErrorResult(message) {
    return toToolResult({ error: true, message: String(message || 'Unknown error') });
  }

  async function wpFetch(path, params = {}) {
    const url = new URL(path, rootRestUrl);

    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        url.searchParams.set(key, String(value));
      }
    });

    const response = await fetch(url.toString(), {
      headers: { 'X-WP-Nonce': nonce || '' }
    });

    if (!response.ok) {
      throw new Error(`REST request failed: ${response.status} ${response.statusText}`);
    }

    return response.json();
  }

  const postTypeLabels = (config.enabled_post_types || []).map((pt) => pt.label.toLowerCase()).join(', ') || 'content';
  const postTypeNames = (config.enabled_post_types || []).map((pt) => pt.name);
  const taxonomyNames = (config.taxonomies || []).map((t) => t.name);

  const toolDefs = {};

  toolDefs.get_site_info = {
    name: 'get_site_info',
    description: `Get information about this website (${config.site_name}) including its purpose, content types, and taxonomies.`,
    inputSchema: { type: 'object', properties: {} },
    async execute() {
      try {
        return toToolResult({
          name: config.site_name,
          description: config.site_description,
          url: config.site_url,
          content_types: (config.enabled_post_types || []).map((pt) => ({
            type: pt.name,
            label: pt.label
          })),
          taxonomies: (config.taxonomies || []).map((taxonomy) => ({
            name: taxonomy.name,
            label: taxonomy.label
          })),
          has_woocommerce: Boolean(config.has_woocommerce && config.woocommerce_enabled)
        });
      } catch (error) {
        return toErrorResult(error.message);
      }
    }
  };

  toolDefs.search_content = {
    name: 'search_content',
    description: `Search this website's ${postTypeLabels} by keyword.`,
    inputSchema: {
      type: 'object',
      properties: {
        query: { type: 'string', description: 'Search keyword or phrase.' },
        type: { type: 'string', description: `Content type. Available: ${postTypeNames.join(', ') || 'none'}.` },
        category: { type: 'string', description: 'Category slug or term identifier (where supported).' },
        per_page: { type: 'number', description: `Number of results to return (1-${config.max_results}).` }
      },
      required: ['query']
    },
    async execute({ query, type, category, per_page }) {
      try {
        const limit = Math.min(Math.max(parseInt(per_page, 10) || config.max_results, 1), config.max_results);
        const selectedTypes = type
          ? (config.enabled_post_types || []).filter((pt) => pt.name === type)
          : (config.enabled_post_types || []);

        const allResults = [];

        for (const postType of selectedTypes) {
          const items = await wpFetch(`wp/v2/${postType.rest_base}`, {
            search: query,
            per_page: limit,
            status: 'publish',
            has_password: config.exclude_password_protected ? false : undefined,
            categories: category || undefined,
            _fields: 'id,title,excerpt,link,date,type'
          });

          for (const item of items) {
            allResults.push({
              id: item.id,
              title: stripHtml(item.title && item.title.rendered),
              excerpt: stripHtml(item.excerpt && item.excerpt.rendered),
              link: item.link,
              date: item.date,
              type: item.type || postType.name
            });
          }
        }

        return toToolResult(allResults.slice(0, limit));
      } catch (error) {
        return toErrorResult(error.message);
      }
    }
  };

  toolDefs.get_content = {
    name: 'get_content',
    description: `Get a specific content item by id or slug from ${postTypeLabels}.`,
    inputSchema: {
      type: 'object',
      properties: {
        id: { type: 'number', description: 'Content ID.' },
        slug: { type: 'string', description: 'Content slug.' },
        type: { type: 'string', description: `Content type. Available: ${postTypeNames.join(', ') || 'none'}.` }
      }
    },
    async execute({ id, slug, type }) {
      try {
        const postType = (config.enabled_post_types || []).find((pt) => pt.name === (type || 'post')) || (config.enabled_post_types || [])[0];
        if (!postType) {
          return toErrorResult('No enabled post types available.');
        }

        let item;

        if (id) {
          item = await wpFetch(`wp/v2/${postType.rest_base}/${id}`, {
            status: 'publish'
          });
        } else if (slug) {
          const items = await wpFetch(`wp/v2/${postType.rest_base}`, {
            slug,
            status: 'publish'
          });
          item = items && items[0];
        } else {
          return toErrorResult('Provide either id or slug.');
        }

        if (!item) {
          return toErrorResult('Content not found.');
        }

        if (config.exclude_password_protected && item.content && item.content.protected) {
          return toErrorResult('Content is password-protected.');
        }

        const content = config.strip_html ? stripHtml(item.content && item.content.rendered) : (item.content && item.content.rendered);

        return toToolResult({
          id: item.id,
          title: stripHtml(item.title && item.title.rendered),
          content,
          excerpt: stripHtml(item.excerpt && item.excerpt.rendered),
          link: item.link,
          date: item.date,
          type: item.type || postType.name
        });
      } catch (error) {
        return toErrorResult(error.message);
      }
    }
  };

  toolDefs.list_terms = {
    name: 'list_terms',
    description: 'List categories, tags, and custom taxonomy terms.',
    inputSchema: {
      type: 'object',
      properties: {
        taxonomy: { type: 'string', description: `Taxonomy name. Available: ${taxonomyNames.join(', ') || 'none'}.` },
        per_page: { type: 'number', description: 'Maximum terms to return (1-100).' }
      }
    },
    async execute({ taxonomy, per_page }) {
      try {
        const selectedTaxonomy = (config.taxonomies || []).find((item) => item.name === (taxonomy || 'category')) || (config.taxonomies || [])[0];

        if (!selectedTaxonomy) {
          return toErrorResult('No taxonomies are available.');
        }

        const limit = Math.min(Math.max(parseInt(per_page, 10) || 50, 1), 100);

        const terms = await wpFetch(`wp/v2/${selectedTaxonomy.rest_base}`, {
          per_page: limit,
          orderby: 'count',
          order: 'desc',
          _fields: 'id,name,slug,count,description'
        });

        return toToolResult(
          terms.map((term) => ({
            id: term.id,
            name: term.name,
            slug: term.slug,
            count: term.count,
            description: stripHtml(term.description)
          }))
        );
      } catch (error) {
        return toErrorResult(error.message);
      }
    }
  };

  toolDefs.get_menu = {
    name: 'get_menu',
    description: 'Get navigation menu links and hierarchy if a menu API is available.',
    inputSchema: {
      type: 'object',
      properties: {
        location: { type: 'string', description: 'Menu location slug (optional).' }
      }
    },
    async execute({ location }) {
      try {
        let menuItems;

        if (location) {
          menuItems = await wpFetch(`wp/v2/menu-items`, {
            location,
            per_page: 100,
            _fields: 'id,title,url,parent,menu_order'
          });
        } else {
          menuItems = await wpFetch('wp/v2/menu-items', {
            per_page: 100,
            _fields: 'id,title,url,parent,menu_order'
          });
        }

        if (!Array.isArray(menuItems) || menuItems.length === 0) {
          return toErrorResult('No menu data found. Ensure a compatible menus REST endpoint is available.');
        }

        return toToolResult(
          menuItems.map((item) => ({
            id: item.id,
            title: stripHtml(item.title && item.title.rendered ? item.title.rendered : item.title),
            url: item.url,
            parent: item.parent || 0,
            order: item.menu_order
          }))
        );
      } catch (error) {
        return toErrorResult(error.message);
      }
    }
  };

  toolDefs.list_archives = {
    name: 'list_archives',
    description: 'List archive buckets by YYYY-MM and count for a post type.',
    inputSchema: {
      type: 'object',
      properties: {
        type: { type: 'string', description: `Post type. Available: ${postTypeNames.join(', ') || 'none'}.` }
      }
    },
    async execute({ type }) {
      try {
        const postType = (config.enabled_post_types || []).find((pt) => pt.name === (type || 'post')) || (config.enabled_post_types || [])[0];

        if (!postType) {
          return toErrorResult('Post type not found.');
        }

        const posts = await wpFetch(`wp/v2/${postType.rest_base}`, {
          per_page: 100,
          status: 'publish',
          has_password: config.exclude_password_protected ? false : undefined,
          orderby: 'date',
          order: 'desc',
          _fields: 'date'
        });

        const monthlyCounts = {};

        posts.forEach((post) => {
          if (!post.date) {
            return;
          }
          const monthKey = String(post.date).slice(0, 7);
          monthlyCounts[monthKey] = (monthlyCounts[monthKey] || 0) + 1;
        });

        return toToolResult(
          Object.keys(monthlyCounts).map((month) => ({ month, count: monthlyCounts[month] }))
        );
      } catch (error) {
        return toErrorResult(error.message);
      }
    }
  };

  if (config.has_woocommerce && config.woocommerce_enabled) {
    toolDefs.search_products = {
      name: 'search_products',
      description: 'Search products by keyword, category, and optional price filters.',
      inputSchema: {
        type: 'object',
        properties: {
          query: { type: 'string', description: 'Keyword.' },
          category: { type: 'string', description: 'Category slug.' },
          min_price: { type: 'number', description: 'Minimum price (major currency unit).' },
          max_price: { type: 'number', description: 'Maximum price (major currency unit).' },
          per_page: { type: 'number', description: `Number of results (1-${config.max_results}).` }
        }
      },
      async execute({ query, category, min_price, max_price, per_page }) {
        try {
          const limit = Math.min(Math.max(parseInt(per_page, 10) || config.max_results, 1), config.max_results);
          const params = { per_page: limit };

          if (query) {
            params.search = query;
          }
          if (category) {
            params.category = category;
          }
          if (min_price !== undefined && min_price !== null && min_price !== '') {
            params.min_price = Math.round(Number(min_price) * 100);
          }
          if (max_price !== undefined && max_price !== null && max_price !== '') {
            params.max_price = Math.round(Number(max_price) * 100);
          }

          const products = await wpFetch('wc/store/v1/products', params);

          return toToolResult(
            products.map((product) => ({
              id: product.id,
              name: product.name,
              slug: product.slug,
              price: product.prices && product.prices.price,
              regular_price: product.prices && product.prices.regular_price,
              sale_price: product.prices && product.prices.sale_price,
              currency: product.prices && product.prices.currency_code,
              short_description: stripHtml(product.short_description),
              link: product.permalink,
              image: product.images && product.images[0] ? product.images[0].src : null,
              on_sale: product.on_sale,
              in_stock: product.is_in_stock,
              average_rating: product.average_rating
            }))
          );
        } catch (error) {
          return toErrorResult(error.message);
        }
      }
    };

    toolDefs.get_product = {
      name: 'get_product',
      description: 'Get detailed product information by id or slug.',
      inputSchema: {
        type: 'object',
        properties: {
          id: { type: 'number', description: 'Product ID.' },
          slug: { type: 'string', description: 'Product slug.' }
        }
      },
      async execute({ id, slug }) {
        try {
          let product;

          if (id) {
            product = await wpFetch(`wc/store/v1/products/${id}`);
          } else if (slug) {
            const products = await wpFetch('wc/store/v1/products', { slug });
            product = products && products[0];
          } else {
            return toErrorResult('Provide either id or slug.');
          }

          if (!product) {
            return toErrorResult('Product not found.');
          }

          return toToolResult({
            id: product.id,
            name: product.name,
            slug: product.slug,
            description: stripHtml(product.description),
            short_description: stripHtml(product.short_description),
            price: product.prices && product.prices.price,
            regular_price: product.prices && product.prices.regular_price,
            sale_price: product.prices && product.prices.sale_price,
            currency: product.prices && product.prices.currency_code,
            on_sale: product.on_sale,
            in_stock: product.is_in_stock,
            link: product.permalink,
            images: (product.images || []).map((image) => ({ src: image.src, alt: image.alt })),
            categories: (product.categories || []).map((category) => ({
              id: category.id,
              name: category.name,
              slug: category.slug
            })),
            average_rating: product.average_rating,
            review_count: product.review_count
          });
        } catch (error) {
          return toErrorResult(error.message);
        }
      }
    };

    toolDefs.get_cart = {
      name: 'get_cart',
      description: 'Get current cart items and totals for the browsing session.',
      inputSchema: { type: 'object', properties: {} },
      async execute() {
        try {
          const cart = await wpFetch('wc/store/v1/cart');

          return toToolResult({
            items: (cart.items || []).map((item) => ({
              id: item.id,
              name: item.name,
              quantity: item.quantity,
              price: item.prices && item.prices.price,
              subtotal: item.totals && item.totals.line_subtotal,
              image: item.images && item.images[0] ? item.images[0].src : null
            })),
            totals: {
              subtotal: cart.totals && cart.totals.total_items,
              tax: cart.totals && cart.totals.total_tax,
              total: cart.totals && cart.totals.total_price,
              currency: cart.totals && cart.totals.currency_code
            },
            item_count: cart.items_count
          });
        } catch (error) {
          return toErrorResult(error.message);
        }
      }
    };

    toolDefs.get_product_categories = {
      name: 'get_product_categories',
      description: 'List product categories from WooCommerce Store API.',
      inputSchema: {
        type: 'object',
        properties: {
          per_page: { type: 'number', description: 'Maximum categories to return (1-100).' }
        }
      },
      async execute({ per_page }) {
        try {
          const limit = Math.min(Math.max(parseInt(per_page, 10) || 50, 1), 100);
          const categories = await wpFetch('wc/store/v1/products/categories', { per_page: limit });

          return toToolResult(
            categories.map((category) => ({
              id: category.id,
              name: category.name,
              slug: category.slug,
              count: category.count,
              parent: category.parent,
              image: category.image ? category.image.src : null
            }))
          );
        } catch (error) {
          return toErrorResult(error.message);
        }
      }
    };
  }

  let registeredCount = 0;

  (config.enabled_tools || []).forEach((toolName) => {
    const definition = toolDefs[toolName];
    if (!definition) {
      return;
    }

    try {
      navigator.modelContext.registerTool(definition);
      registeredCount += 1;
    } catch (error) {
      console.warn(`[Simple MCP] Failed to register tool "${toolName}":`, error);
    }
  });

  console.log(`[Simple MCP] Registered ${registeredCount} tools for "${config.site_name}".`);
})();
