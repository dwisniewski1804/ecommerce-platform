const path = require('path');
const HtmlWebpackPlugin = require('html-webpack-plugin');

module.exports = {
  entry: './src/index.js',
  output: {
    path: path.resolve('/var/www/html/public/build'),
    filename: 'bundle.js',
    clean: true,
    publicPath: '/build/',
  },
  module: {
    rules: [
      {
        test: /\.(js|jsx)$/,
        exclude: /node_modules/,
        use: {
          loader: 'babel-loader',
          options: {
            presets: ['@babel/preset-env', '@babel/preset-react'],
          },
        },
      },
      {
        test: /\.css$/i,
        use: ['style-loader', 'css-loader'],
      },
    ],
  },
  plugins: [
    new HtmlWebpackPlugin({
      template: './public/index.html',
      inject: true, // Automatically inject script tags
    }),
  ],
  resolve: {
    extensions: ['.js', '.jsx'],
  },
  devServer: {
    static: false, // Don't serve static files, use HtmlWebpackPlugin output
    port: 3000,
    host: '0.0.0.0', // Allow external connections in Docker
    hot: true,
    allowedHosts: 'all', // Allow all hosts for Docker networking
    historyApiFallback: {
      index: '/index.html', // Fallback to index.html for client-side routing
    },
    proxy: {
      '/api': {
        target: process.env.API_URL || 'http://nginx:80',
        changeOrigin: true,
        secure: false,
      },
    },
  },
};

