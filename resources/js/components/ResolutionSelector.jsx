import React from 'react';

/**
 * Decodes a Base64 encoded string to JSON
 * @param {string} base64String - The Base64 encoded data-content
 * @returns {object|null} - Decoded JSON object or null if invalid
 */
const decodeDataContent = (base64String) => {
    try {
        const decoded = atob(base64String);
        return JSON.parse(decoded);
    } catch (error) {
        console.error('Failed to decode data-content:', error);
        return null;
    }
};

/**
 * Generates the correct embed URL based on provider name
 * @param {string} provider - The video provider name (e.g., 'vidhide', 'filedon', 'mega')
 * @param {string|number} id - The video ID extracted from decoded data
 * @returns {string} - The formatted embed URL
 */
const getEmbedUrl = (provider, id) => {
    const providerLower = provider.toLowerCase().trim();

    const embedPatterns = {
        vidhide: `https://vidhide.com/embed/${id}`,
        filedon: `https://filedon.com/embed-${id}.html`,
        mega: `https://mega.nz/embed/${id}`,
        mp4upload: `https://mp4upload.com/embed-${id}.html`,
        StreamSB: `https://streamsb.net/embed-${id}.html`,
        doodstream: `https://dood.to/e/${id}`,
        // Add more providers as needed
    };

    return embedPatterns[providerLower] || `https://player.example.com/embed/${id}`;
};

const ResolutionSelector = ({ resolutions = [], onSelect }) => {
    const handleClick = (dataContent, source) => {
        // Step 1: Decode the Base64 data-content
        const decodedData = decodeDataContent(dataContent);

        if (!decodedData) {
            console.error('Invalid data-content, cannot generate embed URL');
            return;
        }

        // Step 2: Extract the video ID from decoded data
        const videoId = decodedData.id;
        const quality = decodedData.q;
        const index = decodedData.i;

        // Step 3: Generate the embed URL based on provider
        const embedUrl = getEmbedUrl(source, videoId);

        // Step 4: Pass the embed URL and metadata to parent
        if (onSelect) {
            onSelect({
                embedUrl,
                videoId,
                quality,
                index,
                source,
                rawData: decodedData
            });
        }
    };

    return (
        <div className="flex flex-wrap gap-3 p-4">
            {resolutions.map((item, index) => (
                <button
                    key={index}
                    data-content={item.dataContent}
                    onClick={() => handleClick(item.dataContent, item.source)}
                    className="flex flex-col items-center px-5 py-3 bg-slate-800 text-white rounded-lg 
                     border border-slate-700 shadow-md
                     hover:bg-slate-700 hover:border-blue-500 hover:scale-105
                     transition-all duration-200 ease-in-out
                     focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-slate-900"
                >
                    <span className="text-lg font-bold text-blue-400">{item.quality}</span>
                    <span className="text-sm text-slate-400 capitalize">{item.source}</span>
                </button>
            ))}
        </div>
    );
};

export default ResolutionSelector;
