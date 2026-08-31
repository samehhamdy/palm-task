import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  images: {
    remotePatterns: [
      { protocol: 'https', hostname: 'images-na.ssl-images-amazon.com' },
      { protocol: 'https', hostname: 'm.media-amazon.com' },
      { protocol: 'https', hostname: 'www.jumia.com.eg' },
      { protocol: 'https', hostname: 'www.noon.com' },
      { protocol: 'https', hostname: 'media.olx.com.eg' },
    ],
  },
};

export default nextConfig;
