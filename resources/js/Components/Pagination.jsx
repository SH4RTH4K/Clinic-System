import { Link } from '@inertiajs/react';

function cleanLabel(label) {
    if (!label) return '';
    return label
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»')
        .replace(/&lsaquo;/g, '‹')
        .replace(/&rsaquo;/g, '›');
}

export default function Pagination({
    links = [],
    from = null,
    to = null,
    total = null,
    itemLabel = 'records',
    className = '',
}) {
    const safeLinks = Array.isArray(links) ? links : [];
    const hasRange = from !== null && to !== null && total !== null && Number(total) > 0;
    const hasPages = safeLinks.length > 3;

    if (!hasRange && !hasPages) return null;

    return (
        <div className={`flex flex-col sm:flex-row items-center gap-3 pt-4 ${hasRange && hasPages ? 'justify-between' : hasRange ? 'justify-between' : 'justify-center'} ${className}`}>
            {hasRange && (
                <p className="text-xs text-gray-600 font-medium tabular-nums" data-testid="pagination-range">
                    Showing <strong className="text-gray-900">{from}</strong>&ndash;<strong className="text-gray-900">{to}</strong> of <strong className="text-gray-900">{total}</strong> {itemLabel}
                </p>
            )}
            {hasPages && (
                <nav
                    aria-label="Pagination"
                    className="flex flex-wrap items-center justify-center gap-1.5"
                >
                    {safeLinks.map((link, index) => {
                        const label = cleanLabel(link.label);

                        if (!link.url) {
                            return (
                                <span
                                    key={index}
                                    className="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs font-medium text-gray-400 select-none cursor-not-allowed"
                                    aria-disabled="true"
                                >
                                    {label}
                                </span>
                            );
                        }

                        if (link.active) {
                            return (
                                <span
                                    key={index}
                                    aria-current="page"
                                    className="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-lg border border-primary-500 bg-primary-500 px-3 text-xs font-bold text-white shadow-sm"
                                >
                                    {label}
                                </span>
                            );
                        }

                        return (
                            <Link
                                key={index}
                                href={link.url}
                                preserveScroll
                                className="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-lg border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-700 hover:border-primary-400 hover:bg-primary-50 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 transition"
                            >
                                {label}
                            </Link>
                        );
                    })}
                </nav>
            )}
        </div>
    );
}

