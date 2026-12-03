import md5Lib from 'blueimp-md5';

/** MD5 hex digest for PayHere hash generation. */
export function md5(str: string): string {
  return md5Lib(str);
}
