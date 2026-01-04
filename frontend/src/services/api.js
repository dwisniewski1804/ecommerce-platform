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
      const data = response.status === 204 ? null : await response.json();
      
      if (!response.ok) {
        throw new Error(data?.error?.message || `HTTP error! status: ${response.status}`);
      }
      
      return data;
    } catch (error) {
      console.error('API request failed:', error);
      throw error;
    }
  }

  // Products
  async getProducts(page = 1) {
    return this.request(`/products?page=${page}`);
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

