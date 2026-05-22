package All_Top_Java_Programs;

public class PalindromeString {
	
	public static boolean isPalindrome(String str)
	{
		String sb=new StringBuilder(str).reverse().toString();
		return str.equalsIgnoreCase(sb);
	}

	public static void main(String[] args) {
		String str="madam5";
		//System.out.println(isPalindrome(str));
		if(isPalindrome(str))
		{
			System.out.println("palindrome String : "+str);
			
		}else {
			System.out.println("not palindrome String : "+str);
		}
		
		
	}
}
