const API_BASE_URL = '/api/v1';

class ApiClient {
  async request(endpoint, options = {}) {
    const url = `${API_BASE_URL}${endpoint}`;
    const config = {
      headers: {
        'Content-Type': 'application/json',
        ...options.headers,
      },
      ...options,
    };

    if (config.body && typeof config.body === 'object') {
      config.body = JSON.stringify(config.body);
    }

    try {
      const response = await fetch(url, config);
      
      // Check if response is JSON
      const contentType = response.headers.get('content-type');
      const isJson = contentType && contentType.includes('application/json');
      
      let data = null;
      if (response.status === 204) {
        data = null;
      } else if (isJson) {
        data = await response.json();
      } else {
        // If not JSON, read as text to get error message
        const text = await response.text();
        throw new Error(`Server error: ${response.status} ${response.statusText}. ${text.substring(0, 200)}`);
      }
      
      if (!response.ok) {
        throw new Error(data?.error?.message || data?.error?.code || `HTTP error! status: ${response.status}`);
      }
      
      return data;
    } catch (error) {
      console.error('API request failed:', error);
      // If it's already an Error with a message, rethrow it
      if (error instanceof Error) {
        throw error;
      }
      // Otherwise wrap it
      throw new Error(error.message || 'Unknown error occurred');
    }
  }

  // Products
  async getProducts(page = 1, limit = 20, filters = {}) {
    const params = new URLSearchParams({
      page: page.toString(),
      limit: limit.toString(),
    });
    
    if (filters.title) {
      params.append('title', filters.title);
    }
    if (filters.minPrice) {
      params.append('minPrice', filters.minPrice.toString());
    }
    if (filters.maxPrice) {
      params.append('maxPrice', filters.maxPrice.toString());
    }
    
    return this.request(`/products?${params.toString()}`);
  }

  async getProduct(id) {
    return this.request(`/products/${id}`);
  }

  async createProduct(product) {
    return this.request('/products', {
      method: 'POST',
      body: product,
    });
  }

  async updateProduct(id, product) {
    return this.request(`/products/${id}`, {
      method: 'PATCH',
      body: product,
    });
  }

  async deleteProduct(id) {
    return this.request(`/products/${id}`, {
      method: 'DELETE',
    });
  }

  // Carts
  async createCart() {
    return this.request('/carts', {
      method: 'POST',
    });
  }

  async getCart(cartId) {
    return this.request(`/carts/${cartId}`);
  }

  async addItemToCart(cartId, productId, qty) {
    return this.request(`/carts/${cartId}/items`, {
      method: 'POST',
      body: { productId, qty },
    });
  }

  async removeItemFromCart(cartId, productId) {
    return this.request(`/carts/${cartId}/items/${productId}`, {
      method: 'DELETE',
    });
  }
}

export default new ApiClient();

