import { normalizePatientImageFile } from '@/Utils/imageUploadHelper';
import React, { useCallback, useEffect, useRef, useState } from 'react';

const MAX_CAPTURE_DIM = 1024;

export default function WebcamCaptureModal({ isOpen, onClose, onCapture }) {
    const videoRef = useRef(null);
    const canvasRef = useRef(null);
    const streamRef = useRef(null);
    const isMountedRef = useRef(true);

    const [stream, setStream] = useState(null);
    const [capturedImage, setCapturedImage] = useState(null);
    const [cameraError, setCameraError] = useState(null);
    const [fallbackError, setFallbackError] = useState('');
    const [isStartingCamera, setIsStartingCamera] = useState(false);
    const [isVideoReady, setIsVideoReady] = useState(false);
    const [isProcessingFallback, setIsProcessingFallback] = useState(false);

    // Default to 'environment' (rear camera) on mobile devices so user can photograph the patient
    const isMobileDevice = typeof navigator !== 'undefined' && /Mobi|Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
    const [facingMode, setFacingMode] = useState(isMobileDevice ? 'environment' : 'user');

    const stopCamera = useCallback(() => {
        if (streamRef.current) {
            streamRef.current.getTracks().forEach((track) => track.stop());
            streamRef.current = null;
        }
        if (videoRef.current) {
            videoRef.current.srcObject = null;
        }
        if (isMountedRef.current) {
            setStream(null);
            setIsVideoReady(false);
        }
    }, []);

    const startCamera = useCallback(async (requestedFacingMode) => {
        stopCamera();
        setIsStartingCamera(true);
        setCameraError(null);
        setFallbackError('');
        setCapturedImage(null);
        setIsVideoReady(false);

        const isSecure = typeof window !== 'undefined' && (
            window.isSecureContext
            || window.location.hostname === 'localhost'
            || window.location.hostname === '127.0.0.1'
        );

        if (!isSecure) {
            setIsStartingCamera(false);
            setCameraError('insecure_context');
            return;
        }

        if (typeof navigator === 'undefined' || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setIsStartingCamera(false);
            setCameraError('unsupported');
            return;
        }

        try {
            let mediaStream;
            try {
                mediaStream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: requestedFacingMode },
                        width: { ideal: 1280 },
                        height: { ideal: 720 },
                    },
                    audio: false,
                });
            } catch {
                mediaStream = await navigator.mediaDevices.getUserMedia({
                    video: true,
                    audio: false,
                });
            }

            if (!isMountedRef.current) {
                mediaStream.getTracks().forEach((track) => track.stop());
                return;
            }

            streamRef.current = mediaStream;
            setStream(mediaStream);
        } catch (err) {
            if (isMountedRef.current) {
                if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                    setCameraError('permission_denied');
                } else {
                    setCameraError('device_error');
                }
            }
        } finally {
            if (isMountedRef.current) {
                setIsStartingCamera(false);
            }
        }
    }, [stopCamera]);

    useEffect(() => {
        isMountedRef.current = true;
        return () => {
            isMountedRef.current = false;
            if (streamRef.current) {
                streamRef.current.getTracks().forEach((track) => track.stop());
                streamRef.current = null;
            }
        };
    }, []);

    useEffect(() => {
        if (!isOpen) {
            stopCamera();
            setCapturedImage(null);
            setCameraError(null);
            setFallbackError('');
            return undefined;
        }

        const prevOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        startCamera(facingMode);

        const handleEscape = (event) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };
        window.addEventListener('keydown', handleEscape);

        return () => {
            document.body.style.overflow = prevOverflow;
            window.removeEventListener('keydown', handleEscape);
            stopCamera();
        };
    }, [isOpen]);

    // Attach active stream cleanly once <video> mounts (fixes Retake black-screen race)
    useEffect(() => {
        if (!isOpen || capturedImage || !stream || !videoRef.current) {
            return;
        }

        const video = videoRef.current;
        if (video.srcObject !== stream) {
            video.srcObject = stream;
        }
        video.play().catch(() => {});
    }, [isOpen, capturedImage, stream]);

    const toggleCamera = () => {
        const nextMode = facingMode === 'environment' ? 'user' : 'environment';
        setFacingMode(nextMode);
        startCamera(nextMode);
    };

    const takeSnapshot = () => {
        if (!videoRef.current || !canvasRef.current) return;

        const video = videoRef.current;
        const srcWidth = video.videoWidth || 640;
        const srcHeight = video.videoHeight || 480;
        if (srcWidth <= 0 || srcHeight <= 0) return;

        const scale = Math.min(1, MAX_CAPTURE_DIM / Math.max(srcWidth, srcHeight));
        const targetWidth = Math.max(1, Math.round(srcWidth * scale));
        const targetHeight = Math.max(1, Math.round(srcHeight * scale));

        const canvas = canvasRef.current;
        canvas.width = targetWidth;
        canvas.height = targetHeight;

        const context = canvas.getContext('2d');
        if (!context) return;

        context.save();
        if (facingMode === 'user') {
            context.translate(targetWidth, 0);
            context.scale(-1, 1);
        }
        context.drawImage(video, 0, 0, targetWidth, targetHeight);
        context.restore();

        const dataUrl = canvas.toDataURL('image/jpeg', 0.86);
        setCapturedImage(dataUrl);
        stopCamera();
    };

    const handleRetake = () => {
        setCapturedImage(null);
        startCamera(facingMode);
    };

    const handleConfirm = () => {
        if (capturedImage) {
            onCapture(capturedImage);
            onClose();
        }
    };

    const handleFileUploadFallback = async (e) => {
        const file = e.target.files?.[0];
        e.target.value = '';
        if (!file) return;

        setIsProcessingFallback(true);
        setFallbackError('');
        try {
            const { previewUrl } = await normalizePatientImageFile(file);
            onCapture(previewUrl);
            onClose();
        } catch (err) {
            setFallbackError(err?.message || 'Unable to process selected photo.');
        } finally {
            setIsProcessingFallback(false);
        }
    };

    if (!isOpen) return null;

    return (
        <div
            className="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-0 sm:p-4"
            role="presentation"
            onMouseDown={(e) => e.target === e.currentTarget && onClose()}
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="webcam-modal-title"
                className="flex flex-col w-full max-w-lg max-h-[94vh] sm:max-h-[90vh] bg-white dark:bg-gray-800 rounded-t-2xl sm:rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-700 overflow-hidden"
            >
                {/* Pinned Header */}
                <div className="shrink-0 flex items-center justify-between px-4 py-3.5 sm:px-5 sm:py-4 border-b border-gray-100 dark:border-gray-700">
                    <div className="flex items-center space-x-2 text-gray-900 dark:text-white font-semibold">
                        <svg className="w-5 h-5 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span id="webcam-modal-title" className="text-sm sm:text-base">Patient Photo Capture</span>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Close camera modal"
                        className="min-w-[40px] min-h-[40px] flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1 rounded-lg hover:bg-gray-100 transition cursor-pointer"
                    >
                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {/* Scrollable Body */}
                <div className="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3">
                    {cameraError ? (
                        <div className="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-xl p-4 sm:p-5 text-center space-y-3">
                            <svg className="w-10 h-10 text-amber-500 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div>
                                <h4 className="text-sm font-semibold text-amber-900 dark:text-amber-200">
                                    {cameraError === 'insecure_context'
                                        ? 'HTTPS Connection Required for Live Stream'
                                        : (cameraError === 'permission_denied'
                                            ? 'Camera Permission Denied'
                                            : 'Live Camera Unavailable')}
                                </h4>
                                <p className="text-xs text-amber-700 dark:text-amber-300 mt-1 max-w-sm mx-auto">
                                    {cameraError === 'insecure_context'
                                        ? 'Live camera streaming requires HTTPS or localhost. Snap a photo directly using your phone camera or choose an image file:'
                                        : (cameraError === 'permission_denied'
                                            ? 'Camera permission was blocked in browser settings. You can snap directly with your mobile camera or choose a photo file:'
                                            : 'No active webcam was detected on this device. Snap with your mobile camera or choose a JPG, PNG, or WEBP file:')}
                                </p>
                            </div>

                            {fallbackError && (
                                <p className="text-xs font-semibold text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2">
                                    {fallbackError}
                                </p>
                            )}

                            <div className="flex flex-col sm:flex-row gap-2.5 justify-center items-stretch sm:items-center pt-1">
                                <label className="min-h-[42px] cursor-pointer px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-lg inline-flex items-center justify-center transition shadow-xs">
                                    <svg className="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    {isProcessingFallback ? 'Processing...' : 'Snap with Mobile Camera'}
                                    <input
                                        type="file"
                                        accept="image/*"
                                        capture="environment"
                                        disabled={isProcessingFallback}
                                        className="hidden"
                                        onChange={handleFileUploadFallback}
                                    />
                                </label>

                                <label className="min-h-[42px] cursor-pointer px-3.5 py-2 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-lg inline-flex items-center justify-center transition">
                                    <svg className="w-3.5 h-3.5 mr-1 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    Choose Photo File
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp,image/*"
                                        disabled={isProcessingFallback}
                                        className="hidden"
                                        onChange={handleFileUploadFallback}
                                    />
                                </label>

                                {cameraError !== 'insecure_context' && (
                                    <button
                                        type="button"
                                        onClick={() => startCamera(facingMode)}
                                        className="min-h-[42px] px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                                    >
                                        Retry
                                    </button>
                                )}
                            </div>
                        </div>
                    ) : (
                        <div className="relative aspect-[4/3] max-h-[54vh] mx-auto bg-black rounded-xl overflow-hidden shadow-inner flex items-center justify-center">
                            {capturedImage ? (
                                <img
                                    src={capturedImage}
                                    alt="Captured Snapshot"
                                    className="w-full h-full object-cover"
                                />
                            ) : (
                                <>
                                    <video
                                        ref={videoRef}
                                        autoPlay
                                        playsInline
                                        muted
                                        onLoadedData={() => {
                                            if (videoRef.current && videoRef.current.videoWidth > 0) {
                                                setIsVideoReady(true);
                                            }
                                        }}
                                        onCanPlay={() => {
                                            if (videoRef.current && videoRef.current.videoWidth > 0) {
                                                setIsVideoReady(true);
                                            }
                                        }}
                                        className={`w-full h-full object-cover ${facingMode === 'user' ? '-scale-x-100' : ''}`}
                                    />
                                    {(isStartingCamera || !isVideoReady) && (
                                        <div className="absolute inset-0 bg-black/75 flex items-center justify-center text-white text-xs">
                                            <svg className="w-5 h-5 animate-spin mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                            </svg>
                                            Initializing camera...
                                        </div>
                                    )}

                                    {isVideoReady && (
                                        <div className="absolute top-3 right-3 z-10">
                                            <button
                                                type="button"
                                                onClick={toggleCamera}
                                                className="px-2.5 py-1.5 bg-black/60 hover:bg-black/80 text-white rounded-lg text-[11px] font-semibold backdrop-blur-xs flex items-center gap-1 shadow-xs transition cursor-pointer"
                                                title={`Switch to ${facingMode === 'environment' ? 'front (selfie)' : 'rear (patient)'} camera`}
                                            >
                                                <span>🔄</span>
                                                <span>{facingMode === 'environment' ? 'Rear Cam' : 'Front Cam'}</span>
                                            </button>
                                        </div>
                                    )}

                                    <div className="absolute inset-4 border-2 border-dashed border-white/40 rounded-xl pointer-events-none flex items-end justify-center pb-2">
                                        <span className="text-[10px] text-white/80 bg-black/55 px-2.5 py-0.5 rounded backdrop-blur-xs">
                                            Align Patient Face Inside Frame
                                        </span>
                                    </div>
                                </>
                            )}
                        </div>
                    )}

                    <canvas ref={canvasRef} className="hidden" />
                </div>

                {/* Pinned Responsive Footer */}
                <div className="shrink-0 px-4 py-3.5 sm:px-5 bg-gray-50 dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700 flex flex-col-reverse sm:flex-row sm:justify-between items-stretch sm:items-center gap-2.5">
                    <button
                        type="button"
                        onClick={onClose}
                        className="min-h-[44px] sm:min-h-0 px-3.5 py-2 text-xs font-medium text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 transition text-center cursor-pointer"
                    >
                        Cancel
                    </button>

                    <div className="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        {capturedImage ? (
                            <>
                                <button
                                    type="button"
                                    onClick={handleRetake}
                                    className="min-h-[44px] sm:min-h-[38px] inline-flex items-center justify-center px-3.5 py-2 bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-lg transition cursor-pointer"
                                >
                                    <svg className="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    Retake
                                </button>
                                <button
                                    type="button"
                                    onClick={handleConfirm}
                                    className="min-h-[44px] sm:min-h-[38px] inline-flex items-center justify-center px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg shadow-xs transition cursor-pointer"
                                >
                                    <svg className="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Use Photo
                                </button>
                            </>
                        ) : (
                            !cameraError && (
                                <button
                                    type="button"
                                    onClick={takeSnapshot}
                                    disabled={isStartingCamera || !isVideoReady}
                                    className="min-h-[44px] sm:min-h-[38px] inline-flex items-center justify-center px-4 py-2 bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white text-xs font-semibold rounded-lg shadow-xs transition cursor-pointer"
                                >
                                    <svg className="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    Take Snapshot
                                </button>
                            )
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
