/** @type {import('next').NextConfig} */
const nextConfig = {
  output: 'export',
  trailingSlash: true,
  reactCompiler: true,

  // Statikus exportnál az image optimalizáció nem elérhető
  images: {
    unoptimized: true,
  },

  // Turbopack csak dev módban, build Webpack-kel fut (browserslist support)
  turbopack: {},

  experimental: {},
};

export default nextConfig;
