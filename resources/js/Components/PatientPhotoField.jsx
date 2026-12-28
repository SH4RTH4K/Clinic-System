import WebcamCaptureModal from '@/Components/WebcamCaptureModal';
import { normalizePatientImageFile } from '@/Utils/imageUploadHelper';
import { useEffect, useState } from 'react';

export default function PatientPhotoField({
    subtitle = 'Attach a photo for clinic identification, patient wristbands, and printable OPD card.',
    existingPhotoUrl = null,
    photoFile = null,
    webcamData = '',
    removePhoto = false,
    errors = {},
    clearLabel = 'Clear Photo',
    onSelectFile,
    onCaptureWebcam,
    onClear,
}) {
    const [showWebcam, setShowWebcam] = useState(false);
    const [normalizedPreview, setNormalizedPreview] = useState('');
    const [sizeLabel, setSizeLabel] = useState('');
    const [clientError, setClientError] = useState('');
    const [isProcessing, setIsProcessing] = useState(false);
    const [existingImgBroken, setExistingImgBroken] = useState(false);

    useEffect(() => {
        setExistingImgBroken(false);
    }, [existingPhotoUrl]);

    useEffect(() => {
        if (!photoFile && !webcamData) {
            setNormalizedPreview('');
            setSizeLabel('');
        }
    }, [photoFile, webcamData]);

    const handleFilePicked = async (e) => {
        const rawFile = e.target.files?.[0];
        e.target.value = '';
        if (!rawFile) return;

        setIsProcessing(true);
        setClientError('');

        try {
            const { file, previewUrl, sizeLabel: computedSize } = await normalizePatientImageFile(rawFile);
            setNormalizedPreview(previewUrl);
            setSizeLabel(computedSize);
            setExistingImgBroken(false);
            onSelectFile(file);
        } catch (err) {
            setClientError(err?.message || 'Unable to process selected photo.');
        } finally {
            setIsProcessing(false);
        }
    };

    const handleWebcamCaptured = (dataUrl) => {
        setClientError('');
        setNormalizedPreview(dataUrl);
        setSizeLabel('');
        setExistingImgBroken(false);
        onCaptureWebcam(dataUrl);
    };

    const handleClearClick = () => {
        setClientError('');
        setNormalizedPreview('');
        setSizeLabel('');
        setExistingImgBroken(false);
        onClear();
    };

    const activePreviewUrl = removePhoto
        ? null
        : (normalizedPreview || webcamData || (!existingImgBroken ? existingPhotoUrl : null));

    const hasPhotoSelectedOrSaved = Boolean(photoFile || webcamData || (!removePhoto && existingPhotoUrl));

    return (
        <section className="rounded-lg border border-gray-200 bg-gray-50/50 p-4" style={{ order: 0 }}>
            <div className="flex flex-wrap items-center justify-between gap-2 mb-1">
                <h3 className="text-sm font-bold uppercase tracking-wider text-gray-800">Patient Photo</h3>
                {sizeLabel && (
                    <span className="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                        ✓ Ready ({sizeLabel})
                    </span>
                )}
            </div>
            <p className="text-xs text-gray-500 mb-4">{subtitle}</p>

            <div className="flex flex-col sm:flex-row items-center sm:items-start gap-4 sm:gap-5">
                <div className="w-24 h-28 rounded-lg border-2 border-gray-300 bg-white flex items-center justify-center overflow-hidden flex-shrink-0 shadow-xs relative">
                    {activePreviewUrl ? (
                        <img
                            src={activePreviewUrl}
                            alt="Patient Preview"
                            onError={() => {
                                if (!normalizedPreview && !webcamData && existingPhotoUrl) {
                                    setExistingImgBroken(true);
                                }
                            }}
                            className="w-full h-full object-cover"
                        />
                    ) : (
                        <div className="text-center p-2 text-gray-400">
                            <svg className="w-8 h-8 mx-auto mb-1 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span className="text-[10px] uppercase font-semibold block">
                                {existingImgBroken ? 'Unavailable' : 'No Photo'}
                            </span>
                        </div>
                    )}
                </div>

                <div className="w-full flex-1 space-y-2.5">
                    <div className="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5">
                        {/* Native Mobile Camera Trigger (HTTP & HTTPS safe) */}
                        <label className="min-h-[42px] sm:min-h-[38px] cursor-pointer inline-flex items-center justify-center px-3.5 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg shadow-xs transition">
                            <svg className="w-4 h-4 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>{isProcessing ? 'Processing...' : 'Take Photo (Mobile Camera)'}</span>
                            <input
                                type="file"
                                accept="image/*"
                                capture="environment"
                                disabled={isProcessing}
                                className="hidden"
                                onChange={handleFilePicked}
                            />
                        </label>

                        <button
                            type="button"
                            disabled={isProcessing}
                            onClick={() => setShowWebcam(true)}
                            className="min-h-[42px] sm:min-h-[38px] inline-flex items-center justify-center px-3.5 py-2 bg-slate-800 hover:bg-slate-900 disabled:opacity-50 text-white text-xs font-semibold rounded-lg shadow-xs transition cursor-pointer"
                        >
                            <svg className="w-4 h-4 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span>Live Webcam</span>
                        </button>

                        <label className="min-h-[42px] sm:min-h-[38px] cursor-pointer inline-flex items-center justify-center px-3.5 py-2 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 text-xs font-semibold rounded-lg shadow-xs transition">
                            <svg className="w-4 h-4 mr-1.5 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            <span>{isProcessing ? 'Processing...' : 'Upload Image File'}</span>
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp,image/*"
                                disabled={isProcessing}
                                className="hidden"
                                onChange={handleFilePicked}
                            />
                        </label>

                        {hasPhotoSelectedOrSaved && (
                            <button
                                type="button"
                                onClick={handleClearClick}
                                className="min-h-[42px] sm:min-h-[38px] inline-flex items-center justify-center px-3 py-2 text-xs font-semibold text-red-600 hover:text-red-800 hover:bg-red-50 rounded-lg transition cursor-pointer"
                            >
                                <svg className="w-3.5 h-3.5 mr-1 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <span>{clearLabel}</span>
                            </button>
                        )}
                    </div>

                    {existingImgBroken && !normalizedPreview && !webcamData && !removePhoto && (
                        <p className="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-md px-2.5 py-1.5">
                            Saved image file could not be loaded. Capture a new photo or upload one to replace it.
                        </p>
                    )}
                    {clientError && <p className="text-xs text-red-600 font-medium">{clientError}</p>}
                    {errors.photo && <p className="text-xs text-red-600 font-medium">{errors.photo}</p>}
                    {errors.photo_webcam_data && <p className="text-xs text-red-600 font-medium">{errors.photo_webcam_data}</p>}
                </div>
            </div>

            <WebcamCaptureModal
                isOpen={showWebcam}
                onClose={() => setShowWebcam(false)}
                onCapture={handleWebcamCaptured}
            />
        </section>
    );
}
