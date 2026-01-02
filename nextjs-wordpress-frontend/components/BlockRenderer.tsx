import Image from 'next/image';
import type { Block } from '@/lib/wordpress';

interface BlockRendererProps {
  blocks: Block[];
}

/**
 * Main Block Renderer Component
 * Renders WordPress Gutenberg blocks as React components
 */
export default function BlockRenderer({ blocks }: BlockRendererProps) {
  if (!blocks || blocks.length === 0) return null;

  return (
    <>
      {blocks.map((block, index) => (
        <BlockComponent key={index} block={block} />
      ))}
    </>
  );
}

/**
 * Individual Block Component
 */
function BlockComponent({ block }: { block: Block }) {
  const { blockName, attrs = {}, content, innerBlocks = [] } = block;

  switch (blockName) {
    case 'core/paragraph':
      return (
        <p className={`mb-4 ${attrs.align ? `text-${attrs.align}` : ''}`}>
          {content}
        </p>
      );

    case 'core/heading':
      const level = block.level || 2;
      const HeadingTag = `h${level}` as keyof JSX.IntrinsicElements;
      const headingClasses = {
        1: 'text-4xl font-bold mb-6 mt-8',
        2: 'text-3xl font-bold mb-5 mt-7',
        3: 'text-2xl font-bold mb-4 mt-6',
        4: 'text-xl font-bold mb-3 mt-5',
        5: 'text-lg font-bold mb-2 mt-4',
        6: 'text-base font-bold mb-2 mt-3',
      };

      return (
        <HeadingTag className={headingClasses[level as keyof typeof headingClasses]}>
          {content}
        </HeadingTag>
      );

    case 'core/image':
      if (!block.url) return null;

      return (
        <figure className="my-8">
          <div className="relative w-full" style={{ aspectRatio: block.width && block.height ? `${block.width}/${block.height}` : 'auto' }}>
            <Image
              src={block.url}
              alt={block.alt || ''}
              width={block.width || 800}
              height={block.height || 600}
              className="w-full h-auto rounded-lg object-cover"
              sizes="(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw"
            />
          </div>
          {block.caption && (
            <figcaption className="text-sm text-gray-600 mt-2 text-center italic">
              {block.caption}
            </figcaption>
          )}
        </figure>
      );

    case 'core/gallery':
      const columns = block.columns || 3;
      return (
        <div className={`grid gap-4 my-8 md:grid-cols-${columns}`}>
          {block.images?.map((image, i) => (
            <div key={i} className="relative aspect-square">
              <Image
                src={image.url}
                alt={image.alt || ''}
                fill
                className="rounded object-cover"
                sizes="(max-width: 768px) 100vw, 33vw"
              />
            </div>
          ))}
        </div>
      );

    case 'core/list':
      const ListTag = block.ordered ? 'ol' : 'ul';
      const listClass = block.ordered
        ? 'list-decimal list-inside mb-4 space-y-2'
        : 'list-disc list-inside mb-4 space-y-2';

      return (
        <ListTag className={listClass}>
          {block.values?.map((item, i) => (
            <li key={i} className="ml-4">
              {item}
            </li>
          ))}
        </ListTag>
      );

    case 'core/quote':
    case 'core/pullquote':
      return (
        <blockquote className="border-l-4 border-blue-500 pl-6 py-4 my-6 italic text-lg bg-gray-50 rounded-r">
          <p className="mb-2">{block.value}</p>
          {block.citation && (
            <cite className="block text-sm text-gray-600 not-italic mt-2 font-medium">
              — {block.citation}
            </cite>
          )}
        </blockquote>
      );

    case 'core/code':
      return (
        <pre className="bg-gray-900 text-gray-100 p-4 rounded-lg overflow-x-auto my-6 text-sm">
          <code>{block.content}</code>
        </pre>
      );

    case 'core/preformatted':
      return (
        <pre className="bg-gray-100 border border-gray-300 p-4 rounded overflow-x-auto my-6 text-sm whitespace-pre-wrap">
          {block.content}
        </pre>
      );

    case 'core/button':
    case 'core/buttons':
      return (
        <div className="my-6">
          <a
            href={block.url || '#'}
            target={block.linkTarget || '_self'}
            rel={block.rel}
            className="inline-block px-6 py-3 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition-colors"
          >
            {block.text}
          </a>
        </div>
      );

    case 'core/columns':
      const columnCount = innerBlocks.length;
      return (
        <div className={`grid md:grid-cols-${columnCount} gap-6 my-8`}>
          {innerBlocks.map((innerBlock, i) => (
            <div key={i}>
              <BlockComponent block={innerBlock} />
            </div>
          ))}
        </div>
      );

    case 'core/column':
      return (
        <div className="space-y-4">
          {innerBlocks.map((innerBlock, i) => (
            <BlockComponent key={i} block={innerBlock} />
          ))}
        </div>
      );

    case 'core/group':
      return (
        <div className="my-6 space-y-4">
          {innerBlocks.map((innerBlock, i) => (
            <BlockComponent key={i} block={innerBlock} />
          ))}
        </div>
      );

    case 'core/cover':
      return (
        <div className="relative my-8 min-h-[400px] rounded-lg overflow-hidden">
          {block.url && (
            <Image
              src={block.url}
              alt=""
              fill
              className="object-cover"
              sizes="100vw"
            />
          )}
          <div
            className="absolute inset-0 bg-black"
            style={{ opacity: (block.attrs?.dimRatio || 50) / 100 }}
          />
          <div className="relative z-10 p-8 text-white">
            {innerBlocks.map((innerBlock, i) => (
              <BlockComponent key={i} block={innerBlock} />
            ))}
          </div>
        </div>
      );

    case 'core/separator':
      return <hr className="my-8 border-t-2 border-gray-300" />;

    case 'core/spacer':
      const height = block.attrs?.height || 100;
      return <div style={{ height: `${height}px` }} />;

    case 'core/embed':
      return (
        <div className="my-8">
          <div className="relative w-full aspect-video rounded-lg overflow-hidden">
            <iframe
              src={block.url}
              className="absolute inset-0 w-full h-full"
              allowFullScreen
              title="Embedded content"
            />
          </div>
          {block.caption && (
            <p className="text-sm text-gray-600 mt-2 text-center">{block.caption}</p>
          )}
        </div>
      );

    case 'core/video':
    case 'core/audio':
      return (
        <div className="my-8">
          {blockName === 'core/video' ? (
            <video controls className="w-full rounded-lg">
              <source src={block.attrs?.src} />
            </video>
          ) : (
            <audio controls className="w-full">
              <source src={block.attrs?.src} />
            </audio>
          )}
          {block.caption && (
            <p className="text-sm text-gray-600 mt-2">{block.caption}</p>
          )}
        </div>
      );

    case 'core/table':
      return (
        <div className="my-8 overflow-x-auto">
          <table className="min-w-full border border-gray-300">
            <tbody>
              {/* Table rendering would need proper HTML parsing */}
              {block.innerHTML && (
                <tr>
                  <td className="p-2" dangerouslySetInnerHTML={{ __html: block.innerHTML }} />
                </tr>
              )}
            </tbody>
          </table>
        </div>
      );

    case 'core/html':
      if (block.content) {
        return (
          <div
            className="my-4"
            dangerouslySetInnerHTML={{ __html: block.content }}
          />
        );
      }
      return null;

    case 'core/shortcode':
      return (
        <div className="my-4 p-4 bg-yellow-50 border border-yellow-200 rounded">
          <p className="text-sm text-yellow-800">
            Shortcode: {block.text}
          </p>
        </div>
      );

    // Fallback: render HTML if available
    default:
      if (block.innerHTML) {
        return (
          <div
            className="my-4"
            dangerouslySetInnerHTML={{ __html: block.innerHTML }}
          />
        );
      }

      // If there are inner blocks, render them
      if (innerBlocks && innerBlocks.length > 0) {
        return (
          <div className="my-4">
            {innerBlocks.map((innerBlock, i) => (
              <BlockComponent key={i} block={innerBlock} />
            ))}
          </div>
        );
      }

      return null;
  }
}
