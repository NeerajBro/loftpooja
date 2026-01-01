import React, { useState, useEffect } from 'react';
import { useAuth } from '../context/AuthContext';
import api from '../services/api';
import './POS.css';

interface MenuItem {
  id: number;
  name: string;
  price: number;
  category_id: number;
  variants?: any[];
  addons?: any[];
}

interface CartItem {
  menu_item_id: number;
  variant_id?: number;
  quantity: number;
  addons?: { addon_id: number }[];
}

const POS: React.FC = () => {
  const { user } = useAuth();
  const [categories, setCategories] = useState<any[]>([]);
  const [menuItems, setMenuItems] = useState<MenuItem[]>([]);
  const [selectedCategory, setSelectedCategory] = useState<number | null>(null);
  const [cart, setCart] = useState<CartItem[]>([]);
  const [orderType, setOrderType] = useState<'dine_in' | 'takeaway' | 'delivery'>('dine_in');
  const [tableNumber, setTableNumber] = useState('');

  useEffect(() => {
    fetchCategories();
    fetchMenuItems();
  }, []);

  const fetchCategories = async () => {
    try {
      const response = await api.get('/v1/categories', {
        params: { outlet_id: user?.outlet?.id }
      });
      // Ensure we always have an array
      const cats = Array.isArray(response.data.data) 
        ? response.data.data 
        : [];
      setCategories(cats);
    } catch (error) {
      console.error('Failed to fetch categories:', error);
      setCategories([]); // Set empty array on error
    }
  };

  const fetchMenuItems = async () => {
    try {
      const response = await api.get('/v1/menu-items', {
        params: { outlet_id: user?.outlet?.id }
      });
      // Ensure we always have an array
      const items = Array.isArray(response.data.data) 
        ? response.data.data 
        : response.data.data?.data || [];
      setMenuItems(items);
    } catch (error) {
      console.error('Failed to fetch menu items:', error);
      setMenuItems([]); // Set empty array on error
    }
  };

  const addToCart = (item: MenuItem) => {
    const existingItem = cart.find(
      cartItem => cartItem.menu_item_id === item.id && !cartItem.variant_id
    );

    if (existingItem) {
      setCart(cart.map(cartItem =>
        cartItem.menu_item_id === item.id && !cartItem.variant_id
          ? { ...cartItem, quantity: cartItem.quantity + 1 }
          : cartItem
      ));
    } else {
      setCart([...cart, {
        menu_item_id: item.id,
        quantity: 1,
        addons: []
      }]);
    }
  };

  const removeFromCart = (index: number) => {
    setCart(cart.filter((_, i) => i !== index));
  };

  const updateQuantity = (index: number, quantity: number) => {
    if (quantity <= 0) {
      removeFromCart(index);
      return;
    }
    setCart(cart.map((item, i) => i === index ? { ...item, quantity } : item));
  };

  const calculateTotal = () => {
    return cart.reduce((total, item) => {
      const menuItem = menuItems.find(mi => mi.id === item.menu_item_id);
      if (!menuItem) return total;
      return total + (menuItem.price * item.quantity);
    }, 0);
  };

  const handleCheckout = async () => {
    if (cart.length === 0) {
      alert('Cart is empty');
      return;
    }

    try {
      const orderData = {
        outlet_id: user?.outlet?.id,
        order_type: orderType,
        table_number: orderType === 'dine_in' ? tableNumber : null,
        items: cart,
      };

      const response = await api.post('/v1/orders', orderData);
      alert('Order created successfully!');
      setCart([]);
      setTableNumber('');
    } catch (error: any) {
      alert(error.response?.data?.message || 'Failed to create order');
    }
  };

  const filteredItems = Array.isArray(menuItems)
    ? (selectedCategory
        ? menuItems.filter(item => item.category_id === selectedCategory)
        : menuItems)
    : [];

  return (
    <div className="pos-container">
      <div className="pos-header">
        <h1>POS System</h1>
        <div className="order-type-selector">
          <button
            className={orderType === 'dine_in' ? 'active' : ''}
            onClick={() => setOrderType('dine_in')}
          >
            Dine In
          </button>
          <button
            className={orderType === 'takeaway' ? 'active' : ''}
            onClick={() => setOrderType('takeaway')}
          >
            Takeaway
          </button>
          <button
            className={orderType === 'delivery' ? 'active' : ''}
            onClick={() => setOrderType('delivery')}
          >
            Delivery
          </button>
        </div>
        {orderType === 'dine_in' && (
          <input
            type="text"
            placeholder="Table Number"
            value={tableNumber}
            onChange={(e) => setTableNumber(e.target.value)}
            className="table-input"
          />
        )}
      </div>

      <div className="pos-content">
        <div className="menu-section">
          <div className="categories">
            <button
              className={selectedCategory === null ? 'active' : ''}
              onClick={() => setSelectedCategory(null)}
            >
              All
            </button>
            {categories.map(category => (
              <button
                key={category.id}
                className={selectedCategory === category.id ? 'active' : ''}
                onClick={() => setSelectedCategory(category.id)}
              >
                {category.name}
              </button>
            ))}
          </div>

          <div className="menu-items">
            {filteredItems.map(item => (
              <div key={item.id} className="menu-item-card" onClick={() => addToCart(item)}>
                <h3>{item.name}</h3>
                <p className="price">₹{item.price.toFixed(2)}</p>
              </div>
            ))}
          </div>
        </div>

        <div className="cart-section">
          <h2>Cart ({cart.length})</h2>
          <div className="cart-items">
            {cart.map((item, index) => {
              const menuItem = menuItems.find(mi => mi.id === item.menu_item_id);
              if (!menuItem) return null;
              return (
                <div key={index} className="cart-item">
                  <div className="cart-item-info">
                    <h4>{menuItem.name}</h4>
                    <p>₹{menuItem.price.toFixed(2)} x {item.quantity}</p>
                  </div>
                  <div className="cart-item-actions">
                    <button onClick={() => updateQuantity(index, item.quantity - 1)}>-</button>
                    <span>{item.quantity}</span>
                    <button onClick={() => updateQuantity(index, item.quantity + 1)}>+</button>
                    <button onClick={() => removeFromCart(index)} className="remove-btn">×</button>
                  </div>
                </div>
              );
            })}
          </div>
          <div className="cart-total">
            <h3>Total: ₹{calculateTotal().toFixed(2)}</h3>
            <button onClick={handleCheckout} className="checkout-btn">
              Checkout
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default POS;

